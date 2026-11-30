@php
    $rekaiRootJson = wp_json_encode((string) ($rekaiRootId ?? ''));
@endphp
@if ($rekaiRootJson)
    <script>
        (function () {
            var rootId = {!! $rekaiRootJson !!};

            function bind() {
                if (!window.__rekai || typeof window.__rekai.checkAndAddEventsToDOM !== 'function') {
                    return;
                }

                var root = document.getElementById(rootId);
                if (!root) {
                    return;
                }

                root.querySelectorAll('.mod-navigation__rekai-button').forEach(function (node) {
                    if (!node.id) {
                        return;
                    }

                    window.__rekai.checkAndAddEventsToDOM('#' + node.id);
                });
            }

            if (window.__rekai) {
                bind();
                return;
            }

            window.addEventListener('rekai.load', bind, { once: true });
        })();
    </script>
@endif
