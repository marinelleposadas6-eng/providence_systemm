/*
 * Six-box OTP code input. Enhances every .otp-input container:
 *  - keeps a hidden <input name="code"> in sync, so existing forms and
 *    endpoints that read a single "code" field keep working unchanged
 *  - types advance to the next box, Backspace on an empty box goes back,
 *    arrow keys navigate, pasting distributes digits across the boxes
 *  - fires a bubbling "otp:complete" event (detail.code) once per
 *    completed entry, so pages can auto-submit
 *  - exposes container.otpInput = { clear(), focus(), value() }
 */
(function () {
    'use strict';

    var DIGITS = 6;

    function initOtp(container) {
        var boxes = Array.prototype.slice.call(container.querySelectorAll('input[type="text"]'));
        if (boxes.length !== DIGITS) return;
        var hidden = container.querySelector('input[type="hidden"][name="code"]');
        var completed = false;

        function value() {
            return boxes.map(function (b) { return b.value; }).join('');
        }

        function sync() {
            if (hidden) hidden.value = value();
            var complete = value().length === DIGITS;
            container.classList.toggle('is-complete', complete);
            if (complete && !completed) {
                completed = true;
                container.dispatchEvent(new CustomEvent('otp:complete', { bubbles: true, detail: { code: value() } }));
            } else if (!complete) {
                completed = false;
            }
        }

        function focusBox(index) {
            if (index < 0) index = 0;
            if (index > DIGITS - 1) index = DIGITS - 1;
            boxes[index].focus();
            boxes[index].select();
        }

        boxes.forEach(function (box, index) {
            box.addEventListener('focus', function () { box.select(); });

            box.addEventListener('input', function () {
                var digits = box.value.replace(/\D+/g, '');
                box.value = digits.slice(-1); // keep only the last typed digit
                sync();
                if (box.value !== '') focusBox(index + 1);
            });

            box.addEventListener('keydown', function (e) {
                if (e.key === 'Backspace' && box.value === '' && index > 0) {
                    e.preventDefault();
                    boxes[index - 1].value = '';
                    sync();
                    focusBox(index - 1);
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    focusBox(index - 1);
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    focusBox(index + 1);
                }
            });

            box.addEventListener('paste', function (e) {
                e.preventDefault();
                var clipboard = e.clipboardData || window.clipboardData;
                var text = clipboard ? clipboard.getData('text') : '';
                var digits = String(text || '').replace(/\D+/g, '').slice(0, DIGITS - index);
                if (!digits) return;
                for (var i = 0; i < digits.length; i++) {
                    boxes[index + i].value = digits.charAt(i);
                }
                sync();
                focusBox(index + digits.length);
            });
        });

        container.otpInput = {
            clear: function () {
                boxes.forEach(function (b) { b.value = ''; });
                completed = false;
                sync();
            },
            focus: function () { focusBox(0); },
            value: value
        };

        sync();
    }

    function initAll() {
        Array.prototype.forEach.call(document.querySelectorAll('.otp-input'), initOtp);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();