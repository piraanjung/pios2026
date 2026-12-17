<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}"> <!-- เพิ่มบรรทัดนี้ -->
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('slogo/ko_envsogo.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('logo/ko_envsogo.png') }}">
    <title>
        EnvSoGo::จัดเก็บถังขยะรายปี
    </title>

    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    {{-- DataTables Bootstrap 5 CSS (ตรงกับ JS 1.13.6) --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <link href="{{ asset('soft-ui/assets/css/nucleo-icons.css') }}" rel="stylesheet" />
    <link href="{{ asset('soft-ui/assets/css/nucleo-svg.css') }}" rel="stylesheet" />
    <link id="pagestyle" href="{{ asset('soft-ui/assets/css/soft-ui-dashboard.min.css') }}" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    <style>
        body, .btn, .form-control, .form-select, .dropdown-menu, .table {
            font-family: "Open Sans", "Sarabun", sans-serif;
        }
        @media (max-width: 767px) {
            .navbar-vertical.navbar-expand-xs {
                max-width: 15.625rem !important;
            }
            .container,
            .container-fluid,
            .container-lg,
            .container-md,
            .container-sm,
            .container-xl,
            .container-xxl {
                padding-left: 8px;
                padding-right: 8px;
            }
        }
        .navbar-vertical.navbar-expand-xs .navbar-collapse {
            display: block;
            overflow-y: auto;
            overflow-x: hidden;
            height: calc(100vh - 5.5rem) !important;
        }
        .navbar-vertical.navbar-expand-xs .navbar-nav .nav .nav-link {
            padding-top: .417rem;
            padding-bottom: .417rem;
            padding-left: 0;
        }
        #overlay {
            position: fixed;
            top: 0;
            z-index: 1050;
            width: 100%;
            height: 100%;
            display: none;
            background: rgba(0, 0, 0, 0.6);
        }
        .btn-group-sm>.btn i, .btn.btn-sm i {
            font-size: 0.95rem;
        }
        .disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }
        @media print {
            .sidenav, .navbar-main, .page-header, .annual-trash-hero-card, .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                max-height: none !important;
            }
            .container-fluid {
                padding: 0 !important;
            }
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script src="https://cdn.datatables.net/plug-ins/1.13.6/pagination/select.js"></script>
    @yield('style')
</head>

<body class="g-sidenav-show  bg-gray-100" id="">
    <div id="overlay">
        <div class="cv-spinner">
            <button class="btn btn-primary btn-sm ml-2 mb-2" type="button" disabled>
                <span class="spinner-border spinner-border" role="status" aria-hidden="true"></span>
                <span class="h3 text-white">โปรดรอสักครู่! มีการสร้างข้อมูลจำนวนมาก...</span>
            </button>
        </div>
    </div>
    <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-3 bg-white"
        id="sidenav-main">
        <div class="sidenav-header">
            <i class="fas fa-times p-3 cursor-pointer text-secondary opacity-5 position-absolute end-0 top-0 d-none d-xl-none"
                aria-hidden="true" id="iconSidenav"></i>
            <a class="navbar-brand m-0" href="{{ route('annual_trash.index') }}">
                <img src="{{ asset('logo/ko_envsogo.png') }}" class="navbar-brand-img h-100"
                    alt="main_logo">
                <span class="ms-1 font-weight-bold">Envsogo::จัดเก็บขยะรายปี</span>
            </a>
        </div>
        <hr class="horizontal dark mt-0">
        <div class="collapse navbar-collapse  w-auto " id="sidenav-collapse-main">
            @include('annual_trash.navigation')
        </div>

    </aside>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <nav
            class="navbar navbar-main navbar-expand-lg bg-transparent shadow-none position-absolute px-4 w-100 z-index-2">
            <div class="container-fluid py-1">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 ps-2 me-sm-6 me-5">
                        <li class="breadcrumb-item text-sm"><a class="text-white opacity-8"
                                href="@yield('route-header', route('annual_trash.index'))">@yield('nav-header', 'จัดเก็บค่าขยะรายปี')</a></li>
                        <li class="breadcrumb-item text-sm text-white active" aria-current="page">@yield('nav-main', 'ขยะรายปี')
                        </li>
                    </ol>
                    <h6 class="text-white font-weight-bolder ms-2">@yield('nav-current', 'ภาพรวม')</h6>
                </nav>
                <div class="sidenav-toggler sidenav-toggler-inner d-xl-block d-none">
                    <a href="javascript:;" class="nav-link text-white p-0">
                        <div class="sidenav-toggler-inner">
                            <i class="sidenav-toggler-line bg-white"></i>
                            <i class="sidenav-toggler-line bg-white"></i>
                            <i class="sidenav-toggler-line bg-white"></i>
                        </div>
                    </a>
                </div>
                <div class="collapse navbar-collapse me-md-0 me-sm-4 mt-sm-0 mt-2" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group"></div>
                    </div>
                    <ul class="navbar-nav justify-content-end">
                        <li class="nav-item d-flex align-items-center">
                            <a href="#" class="nav-link text-white font-weight-bold px-0">
                                <i class="fa fa-user me-sm-1" aria-hidden="true"></i>
                                {{ Auth::user()->firstname." ".Auth::user()->lastname }}
                            </a>
                        </li>
                        <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
                            <a href="javascript:;" class="nav-link text-white p-0" id="iconNavbarSidenav">
                                <div class="sidenav-toggler-inner">
                                    <i class="sidenav-toggler-line bg-white"></i>
                                    <i class="sidenav-toggler-line bg-white"></i>
                                    <i class="sidenav-toggler-line bg-white"></i>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        @php
            $layoutOrgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
            $layoutOrg = App\Models\Admin\Organization::getOrgName($layoutOrgId);
            $layoutOrgLogo = $layoutOrg['org_logo_img'] ?? 'ko_envsogo.png';
        @endphp
        <div class="container-fluid">
            <div class="page-header min-height-150 border-radius-xl mt-4"
                style="background-image: url('{{ asset('soft-ui/assets/img/curved-images/curved0.jpg') }}'); background-position-y: 50%;">
                <span class="mask bg-gradient-primary opacity-6"></span>
            </div>
            <div class="card card-body blur shadow-blur mx-1 mt-n6 overflow-hidden annual-trash-hero-card">
                <div class="row gx-4">
                    <div class="col-auto">
                        <div class="avatar avatar-xl position-relative">
                            <img src="{{ asset('logo/' . $layoutOrgLogo) }}" alt="profile_image"
                                class="w-100 border-radius-lg shadow-sm">
                        </div>
                    </div>
                    <div class="col-auto my-auto">
                        <div class="h-100">
                            <h5 class="mb-1">
                                @yield('page-topic', 'ระบบจัดเก็บค่าขยะรายปี')
                            </h5>
                            @if(!empty($layoutOrg['org_name']))
                                <p class="mb-0 text-xs text-secondary">{{ ($layoutOrg['org_short_type_name'] ?? '') . ($layoutOrg['org_name'] ?? '') }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 my-sm-auto ms-sm-auto me-sm-0 mx-auto mt-3">
                        <div class="nav-wrapper position-relative end-0">

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="container-fluid py-4 ">
            @if ($message = Session::get('message'))
                <div class="alert alert-{{ Session::get('color') }} alert-block">
                    {{-- <button type="button" class="close" data-dismiss="alert">×</button> --}}
                    <strong>{{ $message }}</strong>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
    <span data-class="bg-white" class="d-none" aria-hidden="true"></span>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script src="{{ asset('soft-ui/assets/js/core/popper.min.js') }}"></script>
    <script src="{{ asset('soft-ui/assets/js/core/bootstrap.min.js') }}"></script>
    <script src="{{ asset('soft-ui/assets/js/plugins/perfect-scrollbar.min.js') }}"></script>
    <script src="{{ asset('soft-ui/assets/js/plugins/smooth-scrollbar.min.js') }}"></script>
    <script src="{{ asset('soft-ui/assets/js/soft-ui-dashboard.min.js') }}"></script>

    @include('layouts.partials.sidenav-active')
    @yield('script')
    @yield('scripts')

    <script>
        // $(document).ready(function () {
        //     setTimeout(() => {
        //         $('.alert').toggle('slow')
        //     }, 3000);

        // })

        $(document).ready(function () {
            $('.js-example-basic-single').select2();
        });
    </script>

</body>

</html>
