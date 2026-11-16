import Alpine from 'alpinejs';

Alpine.data('moneyInput', (initialValue, scale) => ({
    raw: '', display: '', composing: false, initialInvalid: false,
    init() {
        const value = String(initialValue ?? '');
        const valid = value.match(/^\d+(?:\.(\d+))?$/);
        if (value !== '' && (!valid || (valid[1]?.length ?? 0) > scale)) {
            this.raw = value;
            this.display = value;
            this.initialInvalid = true;
            return;
        }
        const result = this.format(value, value.length);
        this.raw = result.raw;
        this.display = result.display;
    },
    enable() {
        this.$refs.visible.value = this.display;
        if (this.initialInvalid) this.$refs.visible.setCustomValidity('Số tiền không hợp lệ. Vui lòng nhập lại.');
        this.$refs.visible.removeAttribute('name');
        this.$refs.hidden.value = this.raw;
        this.$refs.hidden.disabled = false;
    },
    format(value, position) {
        let raw = '', rawPosition = 0, decimal = false, fractional = 0;
        for (let i = 0; i < value.length; i++) {
            const char = value[i];
            let keep = false;
            if (char >= '0' && char <= '9' && (!decimal || fractional < scale)) {
                keep = true;
                if (decimal) fractional++;
            } else if (char === '.' && !decimal && scale > 0) {
                keep = true;
                decimal = true;
            }
            if (keep) {
                raw += char;
                if (i < position) rawPosition++;
            }
        }
        if (raw.startsWith('.')) {
            raw = '0' + raw;
            if (rawPosition) rawPosition++;
        }
        const leadingZeros = raw.match(/^0+(?=\d)/)?.[0].length ?? 0;
        raw = raw.slice(leadingZeros);
        rawPosition = Math.max(0, rawPosition - leadingZeros);
        const parts = raw.split('.');
        const display = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',') + (parts.length > 1 ? '.' + parts[1] : '');
        let caret = 0, count = 0;
        while (caret < display.length && count < rawPosition) {
            if (display[caret] !== ',') count++;
            caret++;
        }
        if (value[position - 1] === ',' && display[caret] === ',') caret++;
        return { raw, display, caret };
    },
    onInput(event) {
        if (this.composing || event.isComposing) return;
        const input = event.target;
        const result = this.format(input.value, input.selectionStart ?? input.value.length);
        this.raw = result.raw;
        this.display = result.display;
        input.value = result.display;
        if (this.$refs?.hidden && !this.$refs.hidden.disabled) this.$refs.hidden.value = result.raw;
        input.setCustomValidity('');
        input.setSelectionRange(result.caret, result.caret);
    },
    onPaste(event) {
        const text = event.clipboardData?.getData('text') ?? '';
        const input = event.target;
        const start = input.selectionStart ?? 0, end = input.selectionEnd ?? start;
        const valid = /^(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d+)?$/.test(text);
        const combined = input.value.slice(0, start) + text.replace(/,/g, '') + input.value.slice(end);
        const rawCombined = combined.replace(/,/g, '');
        const match = rawCombined.match(/^\d*(?:\.(\d*))?$/);
        if (!valid || !match || (match[1]?.length ?? 0) > scale) {
            event.preventDefault();
            input.setCustomValidity('Số tiền dán vào không hợp lệ hoặc vượt quá số chữ số thập phân cho phép.');
            input.reportValidity();
        }
    },
    beforeInput(event) {
        if (this.composing || event.isComposing) return;
        const input = event.target;
        const start = input.selectionStart, end = input.selectionEnd;
        if (start === null || end === null || (start !== end && event.inputType !== 'insertText')) return;
        if (event.inputType === 'insertText' && event.data !== null) {
            const proposed = input.value.slice(0, start) + event.data + input.value.slice(end);
            const decimalParts = proposed.replace(/,/g, '').split('.');
            if (!/^[0-9.]$/.test(event.data) || decimalParts.length > 2 || (decimalParts[1]?.length ?? 0) > scale) {
                event.preventDefault();
            }
            return;
        }
        if (event.inputType === 'deleteContentBackward' && start >= 2 && input.value[start - 1] === ',') {
            event.preventDefault();
            input.value = input.value.slice(0, start - 2) + input.value.slice(start);
            input.setSelectionRange(start - 2, start - 2);
            this.onInput(event);
        } else if (event.inputType === 'deleteContentForward' && input.value[start] === ',' && start + 1 < input.value.length) {
            event.preventDefault();
            input.value = input.value.slice(0, start) + input.value.slice(start + 2);
            input.setSelectionRange(start, start);
            this.onInput(event);
        }
    },
}));

Alpine.data('catalogForm', (url, initialGroup, initialSquare, initialPieces, brandUrl, initialBrand) => ({
    group: initialGroup, square: initialSquare, pieces: initialPieces, newGroups: [],
    brand: initialBrand, newBrands: [], brandOpen: false, brandName: '', brandError: '', brandLoading: false, brandTrigger: null,
    groupOpen: false, groupName: '', groupError: '', groupLoading: false, saving: false, trigger: null,
    perBox() {
        const a = String(this.square), b = String(this.pieces);
        if (!/^\d+(\.\d+)?$/.test(a) || !/^\d+(\.\d+)?$/.test(b)) return '—';
        const scale = (a.split('.')[1]?.length || 0) + (b.split('.')[1]?.length || 0);
        let digits = (BigInt(a.replace('.', '')) * BigInt(b.replace('.', ''))).toString().padStart(scale + 1, '0');
        if (scale) digits = digits.slice(0, -scale) + '.' + digits.slice(-scale);
        return digits.replace(/(\.\d*?)0+$/, '$1').replace(/\.$/, '');
    },
    openGroup() { this.trigger = document.activeElement; this.groupOpen = true; this.groupError = ''; this.$nextTick(() => this.$refs.groupName.focus()); },
    closeGroup() { if (!this.groupOpen || this.groupLoading) return; this.groupOpen = false; this.$nextTick(() => this.trigger?.focus()); },
    openBrand() { this.brandTrigger = document.activeElement; this.brandOpen = true; this.brandError = ''; this.$nextTick(() => this.$refs.brandName.focus()); },
    closeBrand() { if (!this.brandOpen || this.brandLoading) return; this.brandOpen = false; this.$nextTick(() => this.brandTrigger?.focus()); },
    async createBrand() {
        if (this.brandLoading) return;
        this.brandLoading = true; this.brandError = '';
        try {
            const response = await fetch(brandUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ name: this.brandName }) });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.errors?.name?.[0] || 'Không thể tạo thương hiệu. Vui lòng thử lại.');
            this.newBrands.push(data);
            this.$nextTick(() => { this.brand = data.id; });
            this.brandName = ''; this.brandLoading = false; this.closeBrand();
        } catch (error) { this.brandError = error instanceof TypeError ? 'Không thể kết nối. Vui lòng thử lại.' : (error.message || 'Không thể tạo thương hiệu. Vui lòng thử lại.'); }
        finally { this.brandLoading = false; }
    },
    trapFocus(event) {
        const controls = [...event.currentTarget.querySelectorAll('input, button:not([disabled])')];
        if (event.shiftKey && document.activeElement === controls[0]) { event.preventDefault(); controls.at(-1).focus(); }
        else if (!event.shiftKey && document.activeElement === controls.at(-1)) { event.preventDefault(); controls[0].focus(); }
    },
    async createGroup() {
        if (this.groupLoading) return;
        this.groupLoading = true; this.groupError = '';
        try {
            const response = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ name: this.groupName }) });
            const data = await response.json();
            if (!response.ok) throw new Error(data.errors?.name?.[0] || 'Không thể tạo nhóm. Vui lòng thử lại.');
            this.newGroups.push(data); this.group = data.id; this.groupName = ''; this.groupLoading = false; this.closeGroup();
        } catch (error) { this.groupError = error.message || 'Không thể kết nối. Vui lòng thử lại.'; }
        finally { this.groupLoading = false; }
    },
}));

window.Alpine = Alpine;
Alpine.start();
