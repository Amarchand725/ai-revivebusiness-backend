<!DOCTYPE html>
<html lang="en-US">

<head>


    <!doctype html>
    <html lang="en">
    <meta http-equiv="content-type" content="text/html;charset=UTF-8" />

    <head>
        <title>Secure Payment | Payment Page</title>
        <meta name="description" content="">





        <meta charset="UTF-8">
        <!-- seo  -->

        <meta name="robots" content="noindex, nofollow">
        <base href="http://127.0.0.1:9001/">
        <link rel="icon" href="img/favicon.png" type="image/png">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
        <!-- <link rel="preconnect" href="https://fonts.gstatic.com"> -->
        <link rel="stylesheet" type="text/css" href="css/nav.css">
        <!-- <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.css">
        <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css"> -->



        <meta name="p:domain_verify" content="d43b7989da7e6e12ed960c47d99a71d5" />

        <style>
            .inner_bg {
                background-size: cover !important;
                padding: 100px 0;
                position: relative;
                background-position: center right !important;
            }

            @import url('https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap');

            body {
                font-family: "Plus Jakarta Sans" !important;
            }

            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                /* font-family: 'Poppins', sans-serif */
            }

            .container {
                margin: 30px auto;
            }

            .container .card {
                width: 100%;
                box-shadow: rgba(0, 0, 0, 0.24) 0px 3px 8px;
                background: #fff;
                border-radius: 0px;
                /* text-align: center; */
            }

            body {
                background: #eee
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

            .btn.btn-primary {
                background-color: #28a745;
                color: #fff;
                box-shadow: none;
                border: none;
                font-size: 16px;
                font-weight: 600;
                height: 100%;
                padding: 10px 20px;

            }

            .btn.btn-primary:focus {
                box-shadow: none;
            }

            .container .card .img-box {
                width: 80px;
                height: 50px;
            }

            .container .card img {
                width: 100%;
                object-fit: fill;
            }

            .container .card .number {
                font-size: 24px;
            }

            .container .card-body .btn.btn-primary .fab.fa-cc-paypal {
                font-size: 32px;
                color: #3333f7;
            }

            .fab.fa-cc-amex {
                color: #1c6acf;
                font-size: 32px;
            }

            .fab.fa-cc-mastercard {
                font-size: 32px;
                color: red;
            }

            .fab.fa-cc-discover {
                font-size: 32px;
                color: orange;
            }

            .c-green {
                color: green;
            }

            .box {
                height: 40px;
                width: 50px;
                display: flex;
                align-items: center;
                justify-content: center;
                background-color: #ddd;
            }

            .btn.btn-primary.payment {
                background-color: #1c6acf;
                color: white;
                border-radius: 0px;
                height: 50px;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-top: 24px;
            }


            .form__div {
                height: 50px;
                position: relative;
                margin-bottom: 24px;
            }

            .form-control {
                width: 100%;
                height: 44px;
                font-size: 14px;
                border: none;
                border-radius: 0;
                outline: none;
                padding: 2px;
                background: none;
                z-index: 1;
                box-shadow: 0 2px 8px #dddddd;
            }

            .form__label {
                position: absolute;
                left: 16px;
                top: 14px;
                background-color: #fff;
                color: #80868B;
                font-size: 12px;
                transition: .3s;
                text-transform: capitalize;
            }

            .form-control:focus+.form__label {
                top: -8px;
                left: 12px;
                color: #28a745;
                font-size: 12px;
                font-weight: 500;
                z-index: 10;
            }

            .up-label+.form__label {
                top: -8px;
                left: 12px;
                font-size: 12px;
                font-weight: 500;
                z-index: 10;
            }

            .form-control:focus {
                border: 1.5px solid #28a745;
                box-shadow: none;
                border-radius: 5px;
                box-shadow: 0 2px 8px #dddddd !important;
            }

            .tacbox {
                display: flex;
                padding-left: 20px;
                padding-bottom: 20px;
                /* padding-top: 1em;
                margin-top: 2em; */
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
        </style>
    </head>

<body>



    <div class="loader-screen">
        <img src="{{ asset('loader.gif') }}" />
    </div>
    <div class="about_area inner_bg" style="background-image:url('{{ asset('assets/payment/about_bg.jpg') }}')">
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
    <div class="container">
        <div id="branding">
            <div id="logoUrl" class="text-center">

            </div>
        </div>
        <div class="row">

            <div class="col-12 mt-4">
                <div class="card p-3">
                    <p class="mb-0 fw-bold h4">Payment Methods</p>
                </div>
            </div>
            <div class="col-12">
                <div class="card p-3">

                    <div class="card-body border p-0">
                        <p class="d-none">
                            <a class="btn btn-primary p-2 w-100 h-100 d-flex align-items-center justify-content-center">
                                <span class="fw-bold">Credit Card</span>
                                <span class="">
                                    <span class="fab fa-cc-amex"></span>
                                    <span class="fab fa-cc-mastercard"></span>
                                    <span class="fab fa-cc-discover"></span>
                                </span>
                            </a>
                        </p>
                        <div class="collapse show p-3 pt-0" id="collapseExample">
                            <div class="row">
                                <div class="col-lg-12">
                                    @if ($invoice->account->descriptor)
                                        <p class="mb-4 text-center">
                                            <span class="fw-bold">The descriptor for this payment
                                                will
                                                be:</span>
                                            <span class="c-green blinkBold"> {{ $invoice->account->descriptor }} </span>
                                        </p>
                                    @endif
                                    <h3 id="brand_name" class="m-0 my-5 p-0 text-center " style="font-weight: bold;">
                                    </h3>
                                </div>
                                <!-- <div class="col-lg-5 mb-lg-0 mb-3">
                                <p class="h4 mb-0">Summary</p>
                                <p class="mb-0"><span class="fw-bold">Name:</span><span class="c-green">: TaShya Carson</span>
                                <p class="mb-0"><span class="fw-bold">Phone:</span><span class="c-green">: +1 (321) 144-9329 </span>
                                <p class="mb-0"><span class="fw-bold">Email:</span><span class="c-green">: tiqesadap@mailinator.com </span>
                                </p>
                                <p class="mb-0">
                                    <span class="fw-bold">Price:</span>
                                    <span class="c-green">:$1</span>
                                </p>
                                <p class="mb-0">
                                    Rerum nisi consequun									</p>
                                <p class="mb-0"><span class="fw-bold">The descriptor for this payment will be:</span><span class="c-green blinkBold"> ASTROSDIGITAL 3238720 </span>
                            </div> -->
                                <div class="col-lg-12">
                                    <form id="paymentForm" action="javascript:void(0)">
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="row">
                                                    <div class="col-sm-4">
                                                        <div class="form__div">

                                                            <input type="text" id="countryId" class="form-control">
                                                            <!-- <select name="country" class="countries form-control" id="countryId">
                                                        <option value="">Select Country</option>
                                                    </select> -->
                                                            <label for="" class="form__label">Country</label>
                                                            <small>i.e USA</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-4">
                                                        <div class="form__div">
                                                            <!-- <select name="state" class="states form-control" id="stateId">
                                                        <option value="">Select State</option>
                                                    </select> -->
                                                            <input type="text" id="stateId"
                                                                class="form-control">
                                                            <label for="" class="form__label">State</label>
                                                            <small>i.e IL</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-4">
                                                        <div class="form__div">
                                                            <!-- <select name="city" class="cities form-control" id="cityId">
                                                        <option value="">Select City</option>
                                                    </select> -->
                                                            <input type="text" id="cityId"
                                                                class="form-control">
                                                            <label for="" class="form__label">City</label>
                                                            <small>i.e Chicago</small>
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label for="field" id="cardError" class=""></label>
                                                <div class="form__div">
                                                    <input type="text" id="card-field" name="card_number"
                                                        class="form-control" placeholder=" ">
                                                    <label for="" class="form__label">Card Number</label>
                                                </div>
                                            </div>

                                            <div class="col-12">
                                                <div class="row">
                                                    <div class="col-lg-6">
                                                        <div class="form__div">
                                                            <!-- <input type="text" class="form-control" placeholder=" "> -->
                                                            <select name="exp_month" id="exp_month"
                                                                class="form-control up-label">
                                                                <option value="01">01</option>
                                                                <option value="02">02</option>
                                                                <option value="03">03</option>
                                                                <option value="04">04</option>
                                                                <option value="05">05</option>
                                                                <option value="06">06</option>
                                                                <option value="07">07</option>
                                                                <option value="08">08</option>
                                                                <option value="09">09</option>
                                                                <option value="10">10</option>
                                                                <option value="11">11</option>
                                                                <option value="12">12</option>
                                                            </select>
                                                            <label for="" class="form__label">MM</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-lg-6">
                                                        <div class="form__div">
                                                            <select name="exp_year" id="exp_year"
                                                                class="form-control up-label">
                                                                @for ($i = date('Y'); $i < date('Y', strtotime('+10 year')); $i++)
                                                                    <option value="{{ $i }}">
                                                                        {{ $i }}</option>
                                                                @endfor
                                                            </select>
                                                            <label for="" class="form__label">YYYY</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-6">
                                                <div class="form__div">
                                                    <input type="password" id="cvv" name="cvv"
                                                        maxlength="3" class="form-control" placeholder=" ">
                                                    <label for="" class="form__label">cvv code</label>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="form__div">
                                                    <input type="text" id="zipcode" name="zipcode"
                                                        maxlength="10" class="form-control" placeholder=" ">
                                                    <label for="" class="form__label">ZIP / POSTAL</label>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form__div">
                                                    <input id="address" type="text" class="form-control"
                                                        placeholder=" ">
                                                    <label for="" class="form__label">Address</label>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-lg-12">
                                                    <div class="tacbox">
                                                        <input id="checkbox" checked disabled type="checkbox" />
                                                        <label class="m-0" for="checkbox"> I agree to these <a
                                                                target="_blank" id="terms_url"
                                                                href="javascript:void(0);">Terms and
                                                                Conditions</a>.</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <button class="btn btn-primary w-100" id="submitPayment">Pay
                                                    {{ $invoice->currencyRelation->sign . number_format($invoice->amount, 2) }}</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="p-4">
                            <h3 class="text-center">Summary</h3>
                            <table class="table table-border table-hover table-striped">
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Description</th>
                                    <th>Price</th>
                                </tr>
                                <tr>
                                    <td>{{ $invoice->lead->name }}</td>
                                    <td>{{ $invoice->lead->phone }}</td>
                                    <td>{{ $invoice->lead->email }}</td>
                                    <td>{{ $invoice->description }}</td>
                                    <td>{{ $invoice->currencyRelation->sign . number_format($invoice->amount, 2) }}
                                    </td>
                                </tr>

                            </table>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
    <!-- ./Tabs -->

    <!-- <script src="js/jquery.min.js"></script> -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10.13.0/dist/sweetalert2.all.min.js"></script>

    <script src="js/countrystatecity.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.js"></script>
    <script>
        $j("#paymentForm").validate({
            rules: {
                card: {
                    required: true,

                },
                country: {
                    required: true,

                },
                state: {
                    required: true,

                },
                city: {
                    required: true,

                },
                cvv: {
                    required: true,

                },
            }
        });
    </script>


    <script>
        $j("#submitPayment").click(function() {
            if (!handleCard()) {
                $j("#cardError").html("<span class='text-danger'>Card number is invalid</span>");
                return false;
            }
            button = $j(this);
            $j(this).attr("disabled", true);
            let country = $j("#countryId").val();
            let state = $j("#stateId").val();
            let city = $j("#cityId").val();
            // let country = $j("#countryId").find(":selected").attr("countryid");
            // let state = $j("#stateId").find(":selected").attr("value");
            // let city = $j("#cityId").find(":selected").attr("value");
            let card = $j("#card-field").val();
            let exp_month = $j("#exp_month").find(":selected").attr("value");
            let exp_year = $j("#exp_year").find(":selected").attr("value");
            let cvv = $j("#cvv").val();
            let address = $j("#address").val();

            let postal_code = $j("#zipcode").val();

            let requestData = {
                token: "{{ $invoice->token }}",
                address: address,
                card_number: card,
                exp_month: exp_month,
                exp_year: exp_year,
                state: state,
                country: country,
                city: city,
                cvv: cvv,
                zipcode: postal_code,
                ip_address: '{{ request()->ip() }}',
            }




            console.log('api request data', requestData);
            $j.ajax({
                url: "{{ url('/api/authorize-net/charge') }}",
                type: "POST",
                data: requestData,
                success: apiSucces,
                error: apiError,
            });

            function apiSucces(data, status) {
                console.log(data, 'api response');
                if (data.code == 200) {
                    swal.fire({
                        type: "success",
                        title: "Payment Sucess!",
                        text: data.message,

                    }).then(function() {
                        window.location.reload();
                    })
                    try {
                        let backUrl = GetParameterValues("back_url")
                        if (backUrl != null) {
                            location.href = backUrl
                        }
                    } catch (err) {
                        console.log("err", err, backUrl)
                    }
                } else {
                    swal.fire({
                        type: "warning",
                        title: "Payment Error!",
                        text: data.message,
                    }).then(function() {
                        window.location.reload();
                    })

                }

                button.attr("disabled", false);

            }

            function apiError(e) {

                console.log(e, 'error')
                Swal.fire({
                    type: "warning",
                    title: "Error!",
                    text: e.responseJSON.message,
                })
                button.attr("disabled", false);

            }
        });





        function handleCard() {
            let card = $j("#card-field").val();
            $j("#cardError").html(validateCardNumber(card) ? "<span class='text-success'>Valid</span>" :
                "<span class='text-danger'>Invalid</span>");
            return validateCardNumber(card);

        }
        // $j("#card-field").on('keypress',handleCard);
        $j("#card-field").on('focusout', handleCard);

        const validateCardNumber = number => {
            //Check if the number contains only numeric value
            //and is of between 13 to 19 digits
            const regex = new RegExp("^[0-9]{13,19}$");
            if (!regex.test(number)) {
                return false;
            }

            return luhnCheck(number);
        }

        const luhnCheck = val => {
            let checksum = 0; // running checksum total
            let j = 1; // takes value of 1 or 2

            // Process each digit one by one starting from the last
            for (let i = val.length - 1; i >= 0; i--) {
                let calc = 0;
                // Extract the next digit and multiply by 1 or 2 on alternative digits.
                calc = Number(val.charAt(i)) * j;

                // If the result is in two digits add 1 to the checksum total
                if (calc > 9) {
                    checksum = checksum + 1;
                    calc = calc - 10;
                }

                // Add the units element to the checksum total
                checksum = checksum + calc;

                // Switch the value of j
                if (j == 1) {
                    j = 2;
                } else {
                    j = 1;
                }
            }

            //Check if it is divisible by 10 or not.
            return (checksum % 10) == 0;
        }

        function GetParameterValues(param) {
            var url = window.location.href
                .slice(window.location.href.indexOf("?") + 1)
                .split("&");
            for (var i = 0; i < url.length; i++) {
                var urlparam = url[i].split("=");
                if (urlparam[0] == param) {
                    return urlparam[1];
                }
            }

            return null
        }
        let termsUrl = GetParameterValues("terms_url");
        if (termsUrl == null) {
            $("#terms_url").closest(".row").hide();
        }
        termsUrl = termsUrl != null ? termsUrl : "javascript:void(0);"
        $j("#terms_url").attr("href", termsUrl);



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
        // $j("#terms_url").attr("href",termsUrl);
    </script>

    <script>
        $j('input').focusout(function() {
            let val = $j(this).val()
            if (val) {
                $j(this).next().css('top', '-6px')

            }
        })
    </script>
</body>

</html>
