@extends('layouts.app')
@section('head')
    <title>Payment Errors List | 360 Trademark Protection</title>

    <style>
        .type-acc .select2-container {
            width: 100% !important;
        }

        @media (max-width: 420px) {
            div.dataTables_wrapper div.dataTables_filter input[type="search"] {
                width: 240px !important;
            }
        }
    </style>
@endsection
@section('content')
    <main class="page-content">
        <!--breadcrumb-->
        <x-breadcrumb :breadCrumbs="['Payment Error', 'Payment Errors List']" />
        {{-- <div class="page-breadcrumb d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-1">Payment Errors ></div>
            <div class="ps-1">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <!-- <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                </li> -->
                        <li class="breadcrumb-item active" aria-current="page">Payment Errors List</li>
                    </ol>
                </nav>
            </div>
            <div class="ms-auto">

            </div>
        </div> --}}
        <!--end breadcrumb-->

        <div class="row">
            <div class="col-lg-12 ">

                @include('messages')


                <table class="table table-bordered data-table table-striped">
                    <thead class="table_head">
                        <tr>
                            <th>Id</th>
                            <th>Invoice Id</th>
                            <th>Name</th>
                            <th>Error</th>
                            <th>Account Name</th>
                            <th>User Name</th>
                            <th>Date/Time</th>
                            {{-- <th>INV ID</th> --}}
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>

            </div>
        </div>
        <!--end row-->

    </main>
@endsection


@section('script')
    <script type="text/javascript">
        $j(function() {

            let currentRequest = null; // Variable to hold the current Ajax request

            var table = $('.data-table').DataTable({
                processing: true,
                serverSide: true,
                bStateSave: true,
                pageLength: 10,
                "language": {
                    "searchPlaceholder": "Search..."
                },
                // responsive: true,
                scrollX: true,
                ajax: function(data, callback, settings) {
                    // Abort the previous request if it exists
                    if (currentRequest) {
                        currentRequest.abort();
                    }

                    // Make a new request and store it in the currentRequest variable
                    currentRequest = $.ajax({
                        url: "{{ route('payment.errors') }}", // Adjust to your route
                        type: 'GET',
                        data: data,
                        success: function(response) {
                            callback(
                                response); // Call the DataTables callback with the response
                        },
                        error: function(xhr, error, thrown) {
                            // Handle error if necessary
                            console.error('Error:', error);
                        }
                    });
                },
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'invoice_id',
                        name: 'invoice_id',
                        render: function(data) {
                            return `<a href='invoice?invoice_id=${data}' target="_blank">${data}</a>`;
                        }
                    },
                    {
                        data: 'name',
                        name: 'name',
                        searchable: true
                    },
                    {
                        data: function(row){
                            return `<span class="applylabelstyle">${row.error}</span>`
                        },
                        name: 'error'
                    },
                    {
                        data: function(row){
                            return `<span class="applylabelstyle">${row.account_name}</span>`
                        },
                        name: 'account_name'
                    },
                    {
                        data: 'user_name',
                        name: 'user_name'
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    },
                    // Uncomment below if you have an action column
                    // {data: 'action', name: 'action', orderable: false, searchable: false },
                ],
                order: [
                    [0, 'desc']
                ], // Fixed array structure for order
                "drawCallback": function () {
                    applyLabelStyles();
                },
            });
            urlPagination(table)
            //const labelElement = document.getElementById('DataTables_Table_0_filter');
            //labelElement.firstChild.firstChild.remove()
        });
    </script>
@endsection
