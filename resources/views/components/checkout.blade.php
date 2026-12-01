<button type="button" id="{{ $id }}" {{ $attributes->merge(['class' => 'razorpay-checkout-button']) }}>
    {{ $slot->isEmpty() ? $buttonText : $slot }}
</button>

@once
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endonce

<script>
    (function () {
        var button = document.getElementById({{ \Illuminate\Support\Js::from($id) }});
        var callbackUrl = {{ \Illuminate\Support\Js::from($callbackUrl) }};
        var csrfToken = {{ \Illuminate\Support\Js::from($csrfToken()) }};
        var options = {{ \Illuminate\Support\Js::from($options) }};

        options.handler = function (response) {
            button.dispatchEvent(new CustomEvent('razorpay:success', { detail: response, bubbles: true }));

            if (!callbackUrl) {
                return;
            }

            var form = document.createElement('form');
            form.method = 'POST';
            form.action = callbackUrl;

            var fields = Object.assign({}, response);
            if (csrfToken) {
                fields._token = csrfToken;
            }

            Object.keys(fields).forEach(function (name) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = fields[name];
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        };

        button.addEventListener('click', function (event) {
            event.preventDefault();

            var checkout = new Razorpay(options);

            checkout.on('payment.failed', function (response) {
                button.dispatchEvent(new CustomEvent('razorpay:failed', { detail: response.error, bubbles: true }));
            });

            checkout.open();
        });
    })();
</script>
