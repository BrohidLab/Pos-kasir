@php
    $aksesKasir = validationAkses('Kasir');
    $roleuser = userRoleName();
@endphp
@extends('component.layout.app')
@push('style')
    <link href="{{ asset('./assets/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
@endpush
@section('content')
    @include('component.partial.alert')
    @include('component.modal.list-product')
    @include('component.modal.edit-keranjang')
    @include('component.modal.request-diskon')
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Kasir</h1>
    </div>
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Keranjang</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('cashier.store_cart') }}" method="POST">
                        @csrf
                        @method('POST')
                        <div class="row">
                            <div class="col-md-7">
                                <label for="product_id">Produk</label>
                                <div class="input-group">
                                    <input type="hidden" id="sub-product-id" name="sub_product_id" />
                                    <input type="text" id="value-search" name="number"
                                        class="form-control bg-gray-200 border-0 small" aria-label="Search"
                                        aria-describedby="basic-addon2" required>
                                    <div class="input-group-append">
                                        <button class="btn btn-primary" id="btnSearch" type="button">
                                            <i class="fas fa-search fa-sm"></i> Pilih Produk
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label for="qty">Qty</label>
                                    <input type="number" class="form-control" name="qty" required />
                                </div>
                            </div>
                            <div class="col-md-12">
                                <hr class="divider" />
                                <div class="text-right">
                                    <button type="submit" class="btn btn-sm btn-success"><i
                                            class="fa fa-cash-register mr-2"></i>
                                        Tambah Keranjang</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">List Keranjang</h6>
                </div>
                <div class="card-body">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Barang</th>
                                <th>Qty</th>
                                <th>Harga</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cart as $index => $items)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $items->product->product->name }}</td>
                                    <td>{{ $items->qty }}</td>
                                    <td>{{ rupiahFormat($items->product->selling_price) }}</td>
                                    <td>{{ rupiahFormat($items->product->selling_price * $items->qty) }}</td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-circle btn-primary btn-edit-cart"
                                            data-item-id="{{ $items->id }}" data-item-qty="{{ $items->qty }}"
                                            title="Edit Data">
                                            <i class="fa fa-pen"></i>
                                        </button>
                                        <button type="button"
                                            class="btn btn-sm btn-circle btn-danger btnDelete btn-delete-cart"
                                            data-item-id="{{ $items->id }}" title="Hapus Data">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Total</h6>
                </div>
                <div class="card-body">
                    <h3 class="font-weight-bold text-primary text-center">{{ rupiahFormat($total) }}</h3>
                    <p class="text-xs text-center text-gray-600">Total keseluruhan belanja</p>
                </div>
            </div>
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Pembayaran</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('cashier.transaction_cashier') }}" method="POST" id="proses-submit">
                        @csrf
                        @method('POST')
                        <div class="form-group">
                            <label>Nama Customer</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name"
                                autocomplete="off" />
                            <input type="hidden" class="form-control" name="customer_id" />
                            <div class="col-md-12" style="position: relative; width: 100%;">
                                <ul id="customer-list" class="dropdown-menu"
                                    style="display:none; position: absolute; z-index: 1000;width: 100%;">
                                    <!-- Pilihan dari AJAX akan ditampilkan di sini -->
                                </ul>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>No Hp Customer</label>
                            <input type="text" class="form-control" name="customer_phone" id="customer_phone" />
                        </div>

                        <div class="form-group">
                            <label>Alamat Customer</label>
                            <input type="text" class="form-control" name="customer_address" id="customer_address" />
                        </div>
                        <div class="form-group">
                            <label>Methode Pembayaran</label>
                            <select name="payment_method" id="payment_method" class="form-control">
                                <option value="1">Cash</option>
                                <option value="2">Transfer</option>
                                <option value="3">Tempo</option>
                                <option value="4">Balance Customer</option>

                            </select>
                        </div>
                        <div class="form-group text-right">
                            @if ($diskon === null)
                                <button type="button" id="btnRequestDiskon" class="btn btn-sm btn-primary"><i
                                        class="fa fa-tag mr-2"></i>Request
                                    Diskon</button>
                            @else
                                <div class="">Diskon : <span
                                        class="btn btn-primary btn-sm">{{ statusDiskon($diskon->status) }}</span></div>
                            @endif
                        </div>
                        <div class="form-group">
                            <label>Total</label>
                            <input type="text" class="form-control" name="total" id="total"
                                value="{{ $total }}" readonly />
                        </div>
                        @if ($diskon !== null)
                            <div class="form-group" id="inp-nominal">
                                <label>Diskon</label>
                                <input type="text" class="form-control" id="diskon" name="diskon"
                                    value="{{ $diskon->amount_discount }}" readonly required />
                            </div>
                            <div class="form-group">
                                <label>Total yang harus dibayar</label>
                                <input type="text" class="form-control" name="grand_total" id="grand_total"
                                    value="{{ $total - $diskon->amount_discount }}" readonly />
                            </div>
                        @else
                            <div class="form-group">
                                <label>Total yang harus dibayar</label>
                                <input type="text" class="form-control" name="grand_total" id="grand_total"
                                    value="{{ $total }}" readonly />
                            </div>
                        @endif

                        <div class="form-group" id="inp-due-date">
                            <label>Jatuh Tempo</label>
                            <input type="date" class="form-control" id="due_date" name="due_date" required />
                        </div>

                        <hr class="divider" />
                        <div class="text-right">
                            <button type="button" id="proses_transaksi" class="btn btn-sm btn-success"><i
                                    class="fa fa-save mr-2"></i>
                                Proses Transaksi</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endsection
    @push('style')
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    @endpush
    @push('script')
        <script src="{{ asset('./assets/vendor/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('./assets/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
        <script src="{{ asset('./assets/js/demo/datatables-demo.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script>
            $(document).ready(function() {
                $("#btnSearch").on('click', function() {
                    $("#listProduct").modal('show');
                });
                $("#btnRequestDiskon").on('click', function() {
                    $('#requestDiskon').modal('show');
                })
                $("#closeModal").on('click', function() {
                    $("#listProduct").modal('hide');
                });
                $(document).on('click', ".btnSelect", function() {
                    var number = $(this).data('item-number');
                    var subProductid = $(this).data('sub-product-id');
                    $("#value-search").val(number);
                    $("#sub-product-id").val(subProductid);
                    $("#listProduct").modal('hide');
                });

                $("#customer_id").select2();
                $(".btn-edit-cart").on('click', function() {
                    var itemsId = $(this).data('item-id');
                    var itemsQty = $(this).data('item-qty');
                    $('#edit_qty').val(itemsQty);
                    $('#cart_id').val(itemsId);
                    $("#edit-qty").modal('show');
                });

                $('#inp-due-date').hide();
                $("#payment_method").on('change', function() {
                    if ($(this).val() === '3') {
                        $("#inp-nominal").hide();
                        $('#inp-kembalian').hide();
                        $('#inp-due-date').show();
                    } else if ($(this).val() === '4') {
                        $("#inp-nominal").hide();
                        $('#inp-kembalian').hide();
                        $('#inp-due-date').hide();
                    } else {
                        $("#inp-nominal").show();
                        $('#inp-kembalian').show();
                        $('#inp-due-date').hide();
                    }
                });

                $("#nominal").on('keyup', function() {
                    $("#kembalian").val($(this).val() - $('#grand_total').val());
                });

                $(".btnDelete").on('click', function() {
                    var idItems = $(this).data('item-id');

                    Swal.fire({
                        icon: 'question',
                        title: "Apakah anda akan menghapus data ini?",
                        showCancelButton: true,
                        confirmButtonText: "Ya",
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url: "{{ route('cashier.delete_cart') }}",
                                type: 'GET',
                                data: {
                                    cart_id: idItems
                                },
                                success: function(res) {
                                    Swal.fire({
                                        title: "Deleted!",
                                        text: res.message,
                                        icon: "success"
                                    });
                                    window.location.reload();
                                },
                                error: function(err) {
                                    Swal.fire({
                                        title: "Failed!",
                                        text: err.message,
                                        icon: "error"
                                    });
                                }
                            })
                        }
                    });
                });

                $("#customer_name").on('keyup', function() {
                    var customer_name = $(this).val();

                    if (customer_name.length >= 2) { // Cari saat input lebih dari 2 karakter
                        $.ajax({
                            url: "{{ route('cashier.customer_search') }}",
                            type: 'POST',
                            dataType: 'json',
                            data: {
                                customer_name: customer_name,
                                _token: '{{ csrf_token() }}'
                            },
                            success: function(res) {
                                var customerList = $("#customer-list");
                                customerList.empty().hide(); // Kosongkan dan sembunyikan dropdown

                                if (res.data.length > 0) {
                                    // Iterasi data dan buat item dropdown
                                    res.data.forEach(function(customer) {
                                        customerList.append(
                                            '<a class="dropdown-item" href="#" data-id="' +
                                            customer.id +
                                            '" data-phone="' + customer.phone +
                                            '" data-address="' + customer.address +
                                            '"><li class="fa fa-circle fa-xs mr-2"></li>' +
                                            customer.name +
                                            '</a>');
                                    });
                                    customerList.show(); // Tampilkan dropdown
                                }
                            },
                            error: function() {
                                console.log("Error fetching supplier data.");
                            }
                        });
                    } else {
                        $("#customer-list").empty()
                            .hide(); // Kosongkan dan sembunyikan dropdown jika input terlalu pendek
                        $('input[name="customer_id"]').val(''); // Kosongkan supplier_id jika input dihapus
                        $('input[name="customer_address"]').val(''); // Kosongkan supplier_id jika input dihapus
                        $('input[name="customer_phone"]').val(''); // Kosongkan supplier_id jika input dihapus
                    }
                });

                $(document).on('click', '#customer-list .dropdown-item', function(e) {
                    e.preventDefault();

                    var selectedCustomerName = $(this).text();
                    var selectedCustomerId = $(this).data('id');
                    var selectedCustomerPhone = $(this).data('phone');
                    var selectedCustomerAddress = $(this).data('address');

                    $('#customer_name').val(selectedCustomerName); // Isi nilai input dengan nama yang dipilih
                    $('input[name="customer_id"]').val(selectedCustomerId);
                    $('input[name="customer_phone"]').val(selectedCustomerPhone);
                    $('input[name="customer_address"]').val(selectedCustomerAddress);

                    $('#customer-list').empty().hide(); // Sembunyikan dropdown setelah memilih
                });
            })
            $(document).ready(function() {
                $("#proses_transaksi").on('click', function() {
                    var payment_mehthod = $("#payment_method").val();
                    var customer = $("#customer_id").val();
                    if (payment_mehthod === '3' || payment_mehthod === '4') {
                        if (customer === null || customer === '') {
                            Swal.fire({
                                title: "Gagal!",
                                text: "Customer tidak boleh kosong.",
                                icon: "error"
                            });
                        } else {
                            if (payment_mehthod === '3' && $("#due_date").val() === '') {
                                Swal.fire({
                                    title: "Informasi!",
                                    text: "Silahkan masukkan tanggal jatuh tempo.",
                                    icon: "info"
                                });
                            } else {
                                $("#proses-submit").submit();
                            }
                        }
                    } else {
                        if ($("#nominal").val() < $("#grand_total").val()) {
                            Swal.fire({
                                title: "Informasi!",
                                text: "Pembayaran transaksi anda kurang.",
                                icon: "info"
                            });
                        } else {
                            $("#proses-submit").submit();
                        }

                    }
                });
            })
        </script>
    @endpush
