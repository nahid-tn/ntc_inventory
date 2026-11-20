<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Customer Payment Receive
        </h2>
    </x-slot>

    <div class="container-fluid py-4">

        <div class="card shadow-sm">

            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Receive Payment from Customer</h5>
            </div>

            <div class="card-body">

                @include('customer_payment.form')

            </div>

        </div>

    </div>

    @include('layouts.footer')

    <link rel="stylesheet"
          href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

    @include('customer_payment.payment-script')

</x-app-layout>