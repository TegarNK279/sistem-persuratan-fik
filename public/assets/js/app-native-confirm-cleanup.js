
(function () {
    'use strict';

    const confirmPattern = /\bconfirm\s*\(/i;

    function getPath(element) {
        try {
            return new URL(
                element.getAttribute('action') || window.location.href,
                window.location.href
            ).pathname.replace(/\/+$/, '');
        } catch (error) {
            return '';
        }
    }

    function isDecisionForm(form) {
        const path = getPath(form);

        return /\/admin\/pengajuan\/\d+\/(?:approve|reject)$/.test(path);
    }

    function removeNativeConfirmHandlers() {
        /*
         * Hapus confirm() inline pada form persetujuan dan penolakan.
         * Konfirmasi akan ditangani oleh modal aplikasi di app.php.
         */
        document.querySelectorAll('form').forEach(function (form) {
            if (!isDecisionForm(form)) {
                return;
            }

            const submitHandler = form.getAttribute('onsubmit');

            if (submitHandler && confirmPattern.test(submitHandler)) {
                form.removeAttribute('onsubmit');
            }

            /*
             * Hapus confirm() inline pada tombol di dalam form
             * approval/rejection.
             */
            form.querySelectorAll('[onclick]').forEach(function (element) {
                const clickHandler = element.getAttribute('onclick');

                if (clickHandler && confirmPattern.test(clickHandler)) {
                    element.removeAttribute('onclick');
                }
            });
        });

        /*
         * Jika link logout masih memiliki confirm() bawaan,
         * gunakan modal logout aplikasi yang sudah tersedia.
         */
        document.querySelectorAll('a.logout-link[onclick]').forEach(
            function (link) {
                const clickHandler = link.getAttribute('onclick');

                if (clickHandler && confirmPattern.test(clickHandler)) {
                    link.removeAttribute('onclick');
                }
            }
        );
    }

    /*
     * File ini dimuat di akhir halaman, sehingga elemen form
     * sudah tersedia ketika handler diperiksa.
     */
    removeNativeConfirmHandlers();

})();
