{{-- resources/views/layouts/app.blade.php - UPDATED SIDEBAR WITH EMPTY LOGO --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Manajemen Rumah Quran Al-Fajar')</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        .sidebar {
            min-height: 100vh;
            background: #96AEAE;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 2rem 1rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 1rem;
        }
        
        .logo-container {
            width: 120px;
            height: 120px;
            margin: 0 auto 1rem auto;
            background: transparent;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
            border: none;
            overflow: hidden;
            position: relative;
        }
        
        .logo-container img {
            width: 120px;
            height: 120px;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }
        
        /* Placeholder untuk logo kosong */
        .logo-placeholder {
            color: rgba(255,255,255,0.5);
            font-size: 2rem;
        }
        
        .app-title {
            color: #B8860B;
            font-size: 1.4rem;
            font-weight: bold;
            margin: 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .app-subtitle {
            color: #2c5c5c;
            font-size: 1.2rem;
            font-weight: bold;
            margin: 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1.5rem;
            margin: 0.25rem 0.5rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }
        
        .sidebar .nav-link:hover {
            background-color: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .sidebar .nav-link.active {
            background-color: #2c5c5c;
            color: white;
            box-shadow: 0 4px 12px rgba(44, 92, 92, 0.5); 
        }
        
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .navbar {
            background: white !important;
            border-bottom: 1px solid #dee2e6;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
        }
        
        .logout-section {
            margin-top: auto;
            padding: 1rem 0.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .logout-section .nav-link {
            background-color: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        
        .logout-section .nav-link:hover {
            background-color: rgba(220, 53, 69, 0.8);
            transform: none;
        }
    </style>
    @yield('styles')
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            @auth
            <div class="col-md-3 col-lg-2 px-0 sidebar d-flex flex-column">
                <!-- Logo Header -->
                <div class="sidebar-header">
                    <div class="logo-container">
                        <img src="{{ asset('images/logo_saya.png') }}" alt="Al-Fajar Logo">
                    </div>
                </div>
                
                <!-- Navigation Menu -->
                <nav class="flex-grow-1 px-2">
                    @if(auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="{{ route('admin.students') }}" class="nav-link {{ request()->routeIs('admin.students*') ? 'active' : '' }}">
                            <i class="fas fa-user-graduate"></i> Data Siswa
                        </a>
                        <a href="{{ route('admin.spp') }}" class="nav-link {{ request()->routeIs('admin.spp*') ? 'active' : '' }}">
                            <i class="fas fa-money-bill-wave"></i> Data SPP
                        </a>
                        <a href="{{ route('admin.donations') }}" class="nav-link {{ request()->routeIs('admin.donations*') ? 'active' : '' }}">
                            <i class="fas fa-hand-holding-heart"></i> List Donatur
                        </a>
                        <a href="{{ route('admin.expenses') }}" class="nav-link {{ request()->routeIs('admin.expenses*') ? 'active' : '' }}">
                            <i class="fas fa-receipt"></i> Pengeluaran
                        </a>
                        <a href="{{ route('admin.reports') }}" class="nav-link {{ request()->routeIs('admin.reports*') ? 'active' : '' }}">
                            <i class="fas fa-chart-bar"></i> Laporan Keuangan
                        </a>
                    @elseif(auth()->user()->role === 'mudir')
                        <a href="{{ route('mudir.dashboard') }}" class="nav-link {{ request()->routeIs('mudir.dashboard') ? 'active' : '' }}">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="{{ route('mudir.students') }}" class="nav-link {{ request()->routeIs('mudir.students') ? 'active' : '' }}">
                            <i class="fas fa-user-graduate"></i> Data Siswa
                        </a>
                        <a href="{{ route('mudir.reports') }}" class="nav-link {{ request()->routeIs('mudir.reports') ? 'active' : '' }}">
                            <i class="fas fa-chart-bar"></i> Laporan Keuangan
                        </a>
                    @elseif(auth()->user()->role === 'orangtua')
                        <a href="{{ route('orangtua.spp') }}" class="nav-link {{ request()->routeIs('orangtua.spp') ? 'active' : '' }}">
                            <i class="fas fa-money-bill-wave"></i> SPP Anak
                        </a>
                        <a href="{{ route('orangtua.progress') }}" class="nav-link {{ request()->routeIs('orangtua.progress') ? 'active' : '' }}">
                            <i class="fas fa-chart-line"></i> Progress Anak
                        </a>
                    @endif
                </nav>
                
                <!-- Logout Section -->
                <div class="logout-section">
                    <form action="{{ route('logout') }}" method="POST" class="d-inline w-100">
                        @csrf
                        <button type="submit" class="nav-link border-0 bg-transparent w-100 text-start">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
            @endauth

            <!-- Main Content -->
            <div class="@auth col-md-9 col-lg-10 @else col-12 @endauth px-0 main-content">
                @auth
                <!-- Top Navbar -->
                <nav class="navbar navbar-expand-lg navbar-light">
                    <div class="container-fluid">
                        <div class="d-flex align-items-center">
                            <h4 class="mb-0">@yield('page-title', '')</h4>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="me-3 text-muted">{{ auth()->user()->name }}</span>
                            <span class="badge bg-{{ auth()->user()->role === 'admin' ? 'primary' : (auth()->user()->role === 'mudir' ? 'success' : 'info') }}">
                                {{ ucfirst(auth()->user()->role) }}
                            </span>
                        </div>
                    </div>
                </nav>
                @endauth

                <!-- Page Content -->
                <div class="@auth px-4 py-3 @else p-0 @endauth">
                    <!-- Alert Messages -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>