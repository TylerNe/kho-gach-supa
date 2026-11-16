const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

function formWithResponse(response) {
    let factory;
    const trigger = { focus() {} };
    const context = {
        Alpine: { data(name, callback) { if (name === 'catalogForm') factory = callback; }, start() {} },
        document: { activeElement: trigger, querySelector() { return { content: 'csrf-token' }; } },
        window: {},
        fetch: async (url, options) => {
            assert.equal(url, '/brands');
            assert.deepEqual(JSON.parse(options.body), { name: 'Nhãn mới' });
            return response;
        },
    };
    const source = fs.readFileSync(path.join(__dirname, '../resources/js/app.js'), 'utf8')
        .replace("import Alpine from 'alpinejs';", '');
    vm.runInNewContext(source, context);
    const form = factory('/groups', '', '', '', '/brands', '');
    const ticks = [];
    form.$nextTick = callback => ticks.push(callback);
    form.$refs = { brandName: { focus() {} } };
    form.openBrand();
    form.brandName = 'Nhãn mới';
    return { form, ticks };
}

test('thương hiệu mới được thêm và tự chọn sau khi render option', async () => {
    const { form, ticks } = formWithResponse({ ok: true, json: async () => ({ id: 'brand-1', name: 'Nhãn mới' }) });
    await form.createBrand();
    while (ticks.length) ticks.shift()();
    assert.equal(form.newBrands.length, 1);
    assert.equal(form.newBrands[0].id, 'brand-1');
    assert.equal(form.brand, 'brand-1');
    assert.equal(form.brandOpen, false);
});

test('lỗi trùng tên được hiển thị và không đổi lựa chọn', async () => {
    const { form } = formWithResponse({ ok: false, json: async () => ({ errors: { name: ['Tên đã tồn tại trong cửa hàng.'] } }) });
    await form.createBrand();
    assert.equal(form.brandError, 'Tên đã tồn tại trong cửa hàng.');
    assert.equal(form.brand, '');
    assert.equal(form.brandOpen, true);
});
