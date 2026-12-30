<!DOCTYPE html>
<html lang="en-US">

<head>
    <title>Secure Payment Notifications | Payment Page</title>
    <meta name="description" content="">
    <meta charset="UTF-8">
    <!-- seo  -->
    <meta name="our_ip" content="{{ request()->server('SERVER_ADDR') }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="img/favicon.png" type="image/png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- <link rel="preconnect" href="https://fonts.gstatic.com"> -->
    <link rel="stylesheet" type="text/css" href="css/nav.css">
    <!-- <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.css">
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css"> -->

    <script src="https://js.stripe.com/v3/"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap');

        body {
            font-family: "Plus Jakarta Sans" !important;
        }

        .inner_bg {
            background-size: cover !important;
            padding: 100px 0;
            position: relative;
            background-position: center right !important;
        }



        .blinkBold {
            font-weight: bold;
            font-size: 18px;
            animation: blinkIt 1s infinite ease-in-out;

        }

        @keyframes blinkIt {
            from {
                color: tan;
            }

            to {
                color: green;
            }
        }

        .main_nav {
            position: absolute;
            z-index: 999;
            width: 100%;
            top: 0;
            background-color: #0000004f;
            padding: 15px 0;
        }

        body {}

        .containerCheckBox span {
            font-size: 14px;
        }

        a:hover {
            text-decoration: none;
        }

        .section1 {
            background-image: url(../img/section1/checkout.jpg);
            background-size: cover;
            background-repeat: no-repeat;
            min-height: 350px;
            padding-bottom: 108px;
        }

        .section2 {
            background: none;
            color: black;
        }

        .paymentHeading {
            color: green;

            font-weight: 600;
        }

        .paymentTabs {
            margin-top: 40px;
        }

        .tab {
            padding: 20px 10px;
            border: 3px solid #b0aeae;
            border-radius: 10px;
            margin: 0 auto;
            text-align: center;
            transition: .4s ease-in-out;
        }

        .tab:hover {
            border: 3px solid green;
            transition: .4s ease-in-out;
        }

        .tab.active {
            border: 3px solid green;

        }

        .tab.active::before {
            font-family: "FontAwesome";
            position: absolute;
            right: 0;
            top: -20px;
            content: "\f058";
            font-size: 40px;
            font-weight: 200;
            color: green;
            background: white;
            height: 40px;

        }

        .paymentDescription {
            font-size: 18px;
            font-weight: 800;

            color: #b0aeae;
            transition: .4s ease-in-out;
        }

        .tab.active .paymentDescription {
            color: green;
        }

        .tab:hover .paymentDescription {
            color: green;
            transition: .3s ease-in-out;
        }

        .myCardPay {
            background: #fcfcfc;
            margin-top: 40px;
            width: 100% !important;
        }

        .card-heading {
            text-align: center;
            /* font-weight: 800; */
            font-size: 23px;
        }

        .submitPay {
            font-size: 18px;
            /* font-weight: 700; */
            padding: 10px 24px;
        }

        /* .authorizeForm *{

    } */
        label {
            float: left !important;
        }

        @media (max-width: 767px) {
            .card-body {
                padding-left: 50px !important;
                padding-right: 50px !important;
            }

            .myContainer {
                margin-top: 10px !important;
            }


            .table td,
            .table th {

                font-size: 9px !important;
            }



        }

        .form-control {
            box-shadow: 0 2px 8px #dddddd;
            border: none !important;
        }

        .form-control:focus {
            border: 3px solid rgb(28, 196, 139) !important;
            box-shadow: none !important;
        }

        .payment-field {
            border-radius: 2px;
            width: 100%;
            margin-bottom: 14px;
            box-shadow: 0 2px 8px #dddddd;
            font-size: 16px;
            transition: 200ms;
            display: inline-block;
        }

        .payment-field input:focus {
            border: 3px solid #1CC48B;
            outline: none !important;
        }

        /* .payment-field:hover {
                box-shadow: 0 2px 4px #dddddd;
            } */

        .payment-field input {
            border: 3px solid #FFFFFF;
            width: 100%;
            border-radius: 2px;
            padding: 4px 8px;
        }

        #payment-fields {
            /* display: flex; */
            /* flex-wrap: wrap; */
            /* justify-content: space-between; */
        }

        input[name="ccnumber"] {
            width: 100%;
            font-size: 1rem;
            border-radius: 5px;
            border-color: #ced4da !important;
            border-width: 1px !important;
        }

        #ccexp,
        #cvv {
            font-size: 1rem !important;
            /* border: 1px solid #ced4da; */
            border-radius: 5px;
        }

        #paymentTokenInfo {
            width: 600px;
            display: block;
            margin: 30px auto;
        }

        .tacbox {
            display: flex;
            padding-top: 1em;
            margin-top: 2em;
            /* border: 3px solid #ddd;
                background-color: #eee; */
            /* max-width: 800px; */
            align-items: center;
            gap: 12px;
        }


        .tacbox input {
            height: 1em;
            width: 1em;
            vertical-align: middle;
        }

        .loader-screen {
            position: fixed;
            background-color: rgba(0, 0, 0, .5);
            width: 100%;
            height: 100vh;
            z-index: 9999;
            display: none;
            justify-content: center;
            align-items: center;
        }



        /* Styling for the card element */
        #card-element {
            border: 1px solid #ccc;
            padding: 10px;
            border-radius: 4px;
            background: white;
            margin-bottom: 20px;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <div class="loader-screen">
        <img src="{{ asset('loader.gif') }}" />
    </div>
    <header>

        <div class="main_nav">
            <div class="container">
                <nav class="navbar navbar-expand-lg navbar-light">
                    <!-- <a class="navbar-brand logo" href="/" data-aos="fade-down" data-aos-duration="1000"> <img class="img-fluid" src="img/logo.png" alt="logo"> </a> -->

                </nav>
            </div>
        </div>
    </header>

    <div class="about_area inner_bg" style="background-image:url('about_bg.jpg')">
        <div class="container">
            <div class="row">
                <div class="col-xl-12">
                    <h2 class="inner_title" data-aos="fade-up" data-aos-duration="1000" style="color:white;">Complete
                        Your Payment</h2>
                </div>
            </div>
        </div>
    </div>



    <!------ Include the above in your HEAD tag ---------->

    <!-- Tabs -->
    <section id="tabs" style="margin-top:-100px">
        <div class="container">
            <div class="mt-2 mb-4">
                <div class="cardInfo">


                    <form class="theForm" action="" id="payment-form">


                        <div class="card myCardPay">
                            <div class="card-header text-center text-black" style="background-color: #d5d5d5">

                                <div id="branding card myCardPay">
                                    <div id="logoUrl" class="text-center">

                                    </div>
                                </div>
                            </div>
                            <div class="card-header text-center text-black">

                                <h1 class="card-heading" style="color:black;">Invoice</h1>
                                <p style="color:black;">Billed to {{ $invoice->lead->name }}</p>
                            </div>

                            <div class="card-body text-center" style="padding-left:40px;padding-right:40px">
                                <h2 class="card-heading">Credit Or Debit Card </h2>
                                <img style="max-width:300px !important"
                                    src="{{ asset('assets/images/visa_mastercard.png') }}" alt="stripe payment icon">

                                @if ($invoice->account->descriptor)
                                    <p class="mb-0"><span class="fw-bold">The descriptor for this payment will
                                            be:</span><span class="c-green blinkBold">
                                            {{ $invoice->account->descriptor }} </span>
                                    </p>
                                @endif
                                <h3 id="brand_name" class="m-0 my-5 p-0 text-center " style="font-weight: bold;"></h3>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="fname">Full Name</label>
                                            <input readonly type="text" name="fname" id="fname"
                                                value="{{ $invoice->lead->name }}" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="fname">Email</label>
                                            <input readonly type="text" name="email" id="email"
                                                value="{{ $invoice->lead->email }}" class="form-control">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="fname">Phone Number</label>
                                            <input readonly type="text" name="phonenumber" id="phonenumber"
                                                value="{{ $invoice->lead->phone }}" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="address">Address</label>
                                            <input type="text" name="address" required id="address"
                                                value="{{ $invoice->address }}" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="city">City</label>
                                            <input type="text" name="city" required id="city" required
                                                placeholder="City" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="zip_code">Zip Code</label>
                                            <input type="text" name="zip_code" required id="zip_code"
                                                value="{{ $invoice->zip_code }}" placeholder="Zip Code"
                                                class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="state">State</label>
                                            <input type="text" name="state" required value=""
                                                id="state" placeholder="State" class="form-control">
                                        </div>
                                    </div>
                                    {{--                                <div class="col-md-12"> --}}
                                    {{--                                    <label>Credit Card</label> --}}
                                    {{--                                    <div class="payment-field w-100" id="ccnumber"></div> --}}
                                    {{--                                </div> --}}

                                </div>
                                {{--                            <div class="row"> --}}
                                {{--                                <div class="col-md-12"> --}}
                                {{--                                    <div id="payment-fields" class="row"> --}}
                                {{--                                        <div class="col-lg-4"> --}}
                                {{--                                            <label>Date</label> --}}
                                {{--                                            <div class="payment-field" id="ccexp"></div> --}}
                                {{--                                        </div> --}}
                                {{--                                        <div class="col-lg-4"> --}}
                                {{--                                            <label>Card CVV</label> --}}
                                {{--                                            <div class="payment-field" id="cvv"></div> --}}
                                {{--                                        </div> --}}
                                {{--                                    </div> --}}
                                {{--                                    <div class="row"> --}}
                                {{--                                        <div class="col-lg-12"> --}}
                                {{--                                            <div class="tacbox"> --}}
                                {{--                                                <input id="checkbox" checked disabled type="checkbox" /> --}}
                                {{--                                                <label class="m-0" for="checkbox"> I agree to these <a target="_blank" id="terms_url" --}}
                                {{--                                                                                                       href="javascript:void(0);">Terms and --}}
                                {{--                                                        Conditions</a>.</label> --}}
                                {{--                                            </div> --}}
                                {{--                                        </div> --}}
                                {{--                                    </div> --}}
                                {{--                                    <div class="text-center"> --}}
                                {{--                                        <button style="margin:0 auto" id="payButton" --}}
                                {{--                                                class="btn btn-success submitPay d-block" type="submit">Finish and --}}
                                {{--                                            Pay</button> --}}
                                {{--                                    </div> --}}


                                {{--                                </div> --}}
                                {{--                            </div> --}}


                                <div id="card-errors" role="alert"></div>
                                <div id="card-element"><!-- A Stripe Element will be inserted here. --></div>

                                <div class="text-center">
                                    <button style="margin:0 auto" id="payButton"
                                        class="btn btn-success submitPay d-block" type="submit">Finish and
                                        Pay</button>
                                </div>
                            </div>
                            <div class="p-4">
                                <table class="table table-border table-hover table-striped">
                                    <tr>
                                        <th>Address</th>
                                        <th>zipcode</th>
                                        <th>Description</th>
                                        <th>Amount</th>
                                    </tr>
                                    <tr>
                                        <td>{{ $invoice->address }}</td>
                                        <td>{{ $invoice->zip_code }}</td>
                                        <td>{{ $invoice->description }}</td>
                                        <td><b>{{ $invoice->currencyRelation->sign . number_format($invoice->amount, 2) }}</b>
                                        </td>
                                    </tr>
                                    <tr>

                                        <td></td>
                                        <td></td>
                                        <td>Total Amount: </td>
                                        <td><b>{{ $invoice->currencyRelation->sign . number_format($invoice->amount, 2) }}</b>
                                        </td>
                                    </tr>
                                </table>

                            </div>

                        </div>
                    </form>
                    <div id="paymentTokenInfo"></div>

                </div>
            </div>
        </div>
        </div>
    </section>
    <!-- ./Tabs -->

    <!-- <script src="js/jquery.min.js"></script> -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10.13.0/dist/sweetalert2.all.min.js"></script>


    <script>
        $j("#btnNav").click(function() {
            var nav = $j(".navMobile");
            $j('.navMobile').toggle();
        })
        const notAllowedCards = <?php echo html_entity_decode(json_encode($invoice->account->not_allowed_cards)); ?>;
    </script>

    <script>
        $j(document).ready(function() {
            $j(window).scroll(function(event) {
                var scroll = $j(window).scrollTop();
                if (scroll > 80) {
                    $j('#navbar').addClass('sticky');
                } else {
                    $j('#navbar').removeClass('sticky');
                }
            });


        });

        // setTimeout(() => {
        //     console.log("delay")
        //     $j('input[name="ccnumber"]').css('display', 'none')
        // }, 6000)


        // $j("#checkbox").change(function() {
        //     if ($j(this).is(":checked")) {
        //         $j("#payButton").prop("disabled", false);
        //     } else {
        //         $j("#payButton").prop("disabled", true);
        //     }
        // });
        var stripe = Stripe(
            '{{ \App\Helpers\DecryptHelper::decryptdata(\App\Helpers\DecryptHelper::getEnv($invoice->account->data[1])) }}'
            );
    </script>



    {{-- <script id="cdn-nmi" src="https://secure.nmi.com/token/Collect.js" data-tokenization-key=""></script> --}}

    <script id="client-js-cdn" data-client-ip="{{ $request->ip_address }}" data-dashboard="{{ url('/api') }}"
        src="{{ asset('js/stripe-client.js') }}?v=25"></script>
    <script>
        let logoUrl = GetParameterValues("logo_url");
        if (logoUrl) {
            const imageItem = document.createElement("img");
            imageItem.src = logoUrl;
            imageItem.style.maxWidth = '250px';
            document.getElementById('logoUrl').appendChild(imageItem);
            const brand_name = "{{ $invoice->lead->brand->brand_name }}";
            $j("#brand_name").text(brand_name);
            // $j("#logoUrl").append(`<img src="${logoUrl}"  />`);
        }
    </script>


</body>

</html>
