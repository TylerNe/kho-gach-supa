const { spawn } = require("child_process");
const TOKEN = process.env.TELEGRAM_BOT_TOKEN;
const ALLOWED = (process.env.ALLOWED_TELEGRAM_IDS || "").split(",").map(Number);
const API = `https://api.telegram.org/bot${TOKEN}`;
let mode = "plan", session = null, offset = 0, busy = false;

const call = (m, body) => fetch(`${API}/${m}`, {
  method: "POST", headers: { "Content-Type": "application/json" },
  body: JSON.stringify(body) }).then(r => r.json());

async function send(chat, text) {
  for (let i = 0; i < text.length; i += 3900)
    await call("sendMessage", { chat_id: chat, text: text.slice(i, i + 3900) });
}

function runClaude(prompt) {
  return new Promise(res => {
    const args = ["-p", "--output-format", "json", "--permission-mode", mode];
    if (session && /^[\w-]+$/.test(session)) args.push("--resume", session);
    const p = spawn("claude", args, { shell: true, cwd: process.env.WORK_DIR });
    let out = "", err = "";
    p.stdout.on("data", d => out += d);
    p.stderr.on("data", d => err += d);
    p.on("close", () => {
      try {
        const j = JSON.parse(out);
        session = j.session_id || session;
        res((j.result || "").trim() || "(không có kết quả)");
      } catch {
        console.log("Loi claude:", err || out);
        res("Có lỗi khi chạy Claude, xem cửa sổ lệnh trên máy.");
      }
    });
    p.stdin.write(prompt);
    p.stdin.end();
  });
}

async function handle(msg) {
  const chat = msg.chat.id, text = (msg.text || "").trim();
  if (!ALLOWED.includes(msg.from.id)) return;
  if (text === "/plan") { mode = "plan"; return send(chat, "Mode: PLAN (chỉ lập kế hoạch)"); }
  if (text === "/auto") { mode = "auto"; return send(chat, "Mode: AUTO"); }
  if (text === "/new") { session = null; return send(chat, "Phiên mới"); }
  if (text === "/status") return send(chat, `Mode: ${mode}\nSession: ${session || "chưa có"}\nBận: ${busy}`);
  if (busy) return send(chat, "Đang chạy việc trước, đợi xong nhé.");
  busy = true;
  await send(chat, `Đang chạy (${mode})...`);
  const r = await runClaude(text);
  busy = false;
  await send(chat, r);
}

(async () => {
  console.log("Token:", TOKEN ? TOKEN.slice(0, 10) + "..." : "THIEU");
  console.log("Allowed:", ALLOWED, "WorkDir:", process.env.WORK_DIR);
  console.log("deleteWebhook:", JSON.stringify(await call("deleteWebhook", {})));
  console.log("getMe:", JSON.stringify(await call("getMe", {})));
  while (true) {
    try {
      const r = await call("getUpdates", { offset, timeout: 30 });
      if (!r.ok) { console.log("Loi Telegram:", JSON.stringify(r)); await new Promise(x => setTimeout(x, 3000)); continue; }
      for (const u of r.result) {
        offset = u.update_id + 1;
        if (u.message) {
          console.log("Nhan tu id", u.message.from.id, ":", u.message.text);
          handle(u.message).catch(e => console.log("Loi handle:", e));
        }
      }
    } catch (e) { console.log("Loi mang:", e.message); await new Promise(x => setTimeout(x, 3000)); }
  }
})();