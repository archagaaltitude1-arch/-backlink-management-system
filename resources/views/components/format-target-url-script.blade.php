@pushOnce('scripts', 'format-target-url')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var suffixes = ['co.uk', 'org.uk', 'ac.uk', 'com.au', 'net.au', 'org.au', 'co.nz', 'com.lk', 'co.in', 'com.sg', 'com.br', 'co.za', 'com.mx'];

            function needsWww(host) {
                if (host.indexOf('www.') === 0) {
                    return false;
                }

                for (var i = 0; i < suffixes.length; i++) {
                    var suffix = '.' + suffixes[i];
                    if (host.slice(-suffix.length) === suffix) {
                        return host.slice(0, -suffix.length).indexOf('.') === -1;
                    }
                }

                return host.split('.').length === 2;
            }

            function formatTargetUrl(value, format) {
                var raw = String(value || '').trim();
                if (raw === '' || /\s/.test(raw)) {
                    return raw;
                }

                var candidate = /^[a-z][a-z0-9+.-]*:\/\//i.test(raw) ? raw : 'https://' + raw;
                var parsed;

                try {
                    parsed = new URL(candidate);
                } catch (error) {
                    return raw;
                }

                var host = parsed.hostname.toLowerCase();
                if (!/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/.test(host)) {
                    return raw;
                }

                if (format === 'domain') {
                    host = host.indexOf('www.') === 0 ? host.slice(4) : host;
                } else if (host.indexOf('www.') !== 0 && needsWww(host)) {
                    host = 'www.' + host;
                }

                var path = parsed.pathname === '/' ? '' : parsed.pathname;
                var tail = path + (parsed.search || '') + (parsed.hash || '');

                if (format === 'https') {
                    return 'https://' + host + (parsed.port ? ':' + parsed.port : '') + tail;
                }

                return host + tail;
            }

            function previewFor(input) {
                var group = input.parentElement ? input.parentElement.parentElement : null;
                return group ? group.querySelector('[data-target-url-preview]') : null;
            }

            function refresh(input) {
                var select = input.parentElement ? input.parentElement.querySelector('[data-url-format]') : null;
                var format = select ? select.value : 'https';
                var saved = formatTargetUrl(input.value, format);
                var preview = previewFor(input);

                if (!preview) {
                    return saved;
                }

                if (String(input.value || '').trim() === '') {
                    preview.textContent = 'Choose https://, www, or the domain name.';
                } else if (saved === String(input.value || '').trim() && !/^(?:https:\/\/|www\.)/i.test(saved) && format !== 'domain') {
                    preview.textContent = 'Enter a domain name, such as example.com/page.';
                } else {
                    preview.textContent = 'Saved as ' + saved;
                }

                return saved;
            }

            document.querySelectorAll('[data-target-url]').forEach(function (input) {
                var select = input.parentElement ? input.parentElement.querySelector('[data-url-format]') : null;
                input.addEventListener('input', function () {
                    refresh(input);
                });
                if (select) {
                    select.addEventListener('change', function () {
                        input.value = formatTargetUrl(input.value, select.value);
                        refresh(input);
                    });
                }
                refresh(input);
            });

            document.querySelectorAll('form').forEach(function (form) {
                form.addEventListener('submit', function () {
                    form.querySelectorAll('[data-target-url]').forEach(function (input) {
                        var select = input.parentElement ? input.parentElement.querySelector('[data-url-format]') : null;
                        input.value = formatTargetUrl(input.value, select ? select.value : 'https');
                    });
                });
            });
        });
    </script>
@endpushOnce
