const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

function createMoney(value = '', scale = 2) {
    let factory;
    const context = {
        Alpine: { data(name, callback) { if (name === 'moneyInput') factory = callback; }, start() {} },
        window: {},
    };
    const source = fs.readFileSync(path.join(__dirname, '../resources/js/app.js'), 'utf8')
        .replace("import Alpine from 'alpinejs';", '');
    vm.runInNewContext(source, context);
    const money = factory(value, scale);
    money.init();
    money.$refs = { hidden: { disabled: false, value: money.raw } };
    return money;
}

function input(value, caret = value.length) {
    return {
        value, selectionStart: caret, selectionEnd: caret, validity: '',
        setSelectionRange(start, end) { this.selectionStart = start; this.selectionEnd = end; },
        setCustomValidity(message) { this.validity = message; },
        reportValidity() {},
    };
}

test('định dạng và gửi số thô không chuyển float', () => {
    const money = createMoney();
    const el = input('100000');
    money.onInput({ target: el });
    assert.equal(el.value, '100,000');
    assert.equal(money.$refs.hidden.value, '100000');
    const large = input('1234567890123456.50');
    money.onInput({ target: large });
    assert.equal(large.value, '1,234,567,890,123,456.50');
    assert.equal(money.raw, '1234567890123456.50');
});

test('dán số hợp lệ, từ chối định dạng mơ hồ và giới hạn phần thập phân', () => {
    const money = createMoney('', 2);
    const el = input('');
    let prevented = false;
    const paste = text => money.onPaste({ target: el, clipboardData: { getData: () => text }, preventDefault() { prevented = true; } });
    paste('1,234.5');
    assert.equal(prevented, false);
    el.value = '1,234.5'; el.setSelectionRange(el.value.length, el.value.length);
    money.onInput({ target: el });
    assert.equal(money.raw, '1234.5');
    el.value = ''; el.setSelectionRange(0, 0); prevented = false;
    paste('100000');
    assert.equal(prevented, false);
    paste('1.234,56');
    assert.equal(prevented, true);
    assert.match(el.validity, /không hợp lệ/);
    prevented = false;
    paste('1.234');
    assert.equal(prevented, true);
});

test('sửa giữa chuỗi giữ con trỏ và chỉ cho một dấu chấm', () => {
    const money = createMoney('', 2);
    const el = input('1,2934', 4);
    money.onInput({ target: el });
    assert.equal(el.value, '12,934');
    assert.equal(el.selectionStart, 4);
    const extra = input('12.3.456');
    money.onInput({ target: extra });
    assert.equal(money.raw, '12.34');
});

test('không xóa chữ số cũ khi gõ vượt scale ở giữa', () => {
    const money = createMoney('1.23', 2);
    const el = input('1.23', 2);
    let prevented = false;
    money.beforeInput({ target: el, inputType: 'insertText', data: '9', preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(el.value, '1.23');
    assert.equal(money.raw, '1.23');
});

test('xóa lùi và xóa tới qua dấu phẩy', () => {
    const money = createMoney();
    const back = input('12,345', 3);
    let prevented = false;
    money.beforeInput({ target: back, inputType: 'deleteContentBackward', preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(back.value, '1,345');
    assert.equal(money.raw, '1345');
    const forward = input('12,345', 2);
    money.beforeInput({ target: forward, inputType: 'deleteContentForward', preventDefault() {} });
    assert.equal(forward.value, '1,245');
    assert.equal(money.raw, '1245');
});

test('không âm thầm thay đổi giá trị cũ không hợp lệ', () => {
    const money = createMoney('1,234.5');
    assert.equal(money.raw, '1,234.5');
    assert.equal(money.display, '1,234.5');
    assert.equal(money.initialInvalid, true);
});

test('chuyển quyền gửi từ input hiển thị sang input thô', () => {
    const money = createMoney('1234.5');
    const visible = { value: '', name: 'sale_price', removeAttribute(name) { delete this[name]; }, setCustomValidity() {} };
    const hidden = { value: '', disabled: true, name: 'sale_price' };
    money.$refs = { visible, hidden };
    money.enable();
    assert.equal(visible.value, '1,234.5');
    assert.equal(visible.name, undefined);
    assert.equal(hidden.value, '1234.5');
    assert.equal(hidden.disabled, false);
});

test('hoàn thành composition trước khi định dạng', () => {
    const money = createMoney('1');
    const el = input('1234');
    money.composing = true;
    money.onInput({ target: el, isComposing: true });
    assert.equal(money.raw, '1');
    money.composing = false;
    money.onInput({ target: el });
    assert.equal(money.raw, '1234');
    assert.equal(el.value, '1,234');
});

test('giữ tối đa 8 số thập phân và khởi tạo từ chuỗi', () => {
    const money = createMoney('100000.12345678', 8);
    assert.equal(money.display, '100,000.12345678');
    const el = input('100,000.123456789');
    money.onInput({ target: el });
    assert.equal(money.raw, '100000.12345678');
});
