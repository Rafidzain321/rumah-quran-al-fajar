{{-- resources/views/mudir/reports/print.blade.php - UPDATE WITH PERIOD INFO --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - {{ $periodText ?? 'Tahun ' . ($year ?? date('Y')) }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            font-size: 12px;
            color: #000;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
        }

        .header h1 {
            margin: 0;
            font-size: 18px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header h2 {
            margin: 5px 0;
            font-size: 16px;
            font-weight: bold;
            color: #2c3e50;
        }

        .header p {
            margin: 5px 0;
            font-size: 12px;
        }

        /* Period highlight styling */
        .period-highlight {
            background-color: #f8f9fa;
            border: 2px solid #007bff;
            border-radius: 8px;
            padding: 10px;
            margin: 10px 0;
        }

        .period-all-years {
            background-color: #fff3cd;
            border-color: #ffc107;
            color: #856404;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
            vertical-align: middle;
        }

        .report-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }

        .report-table .number-col {
            text-align: center;
            width: 40px;
        }

        .report-table .date-col {
            text-align: center;
            width: 80px;
        }

        .report-table .amount-col {
            text-align: right;
            width: 120px;
        }

        .report-table .description-col {
            width: auto;
        }

        .total-row {
            background-color: #f5f5f5;
            font-weight: bold;
        }

        .total-row td {
            border-top: 2px solid #000;
        }

        .section-header {
            background-color: #e0e0e0;
            font-weight: bold;
            text-align: center;
        }

        .amount {
            font-family: 'Courier New', monospace;
        }

        .signature-section {
            margin-top: 50px;
            display: flex;
            justify-content: flex-end;
        }

        .signature-box {
            text-align: center;
            width: 200px;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 60px;
            padding-top: 5px;
        }

        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .print-button:hover {
            background: #0056b3;
        }

        @media print {
            body {
                margin: 0;
                padding: 15px;
            }

            .print-button {
                display: none !important;
            }

            .report-table th,
            .report-table td {
                border: 1px solid #000;
                padding: 6px;
            }
        }

        .no-data {
            text-align: center;
            font-style: italic;
            color: #666;
        }

        .summary-table {
            width: 50%;
            margin: 20px auto;
        }

        /* Data range info */
        .data-info {
            background-color: #e9ecef;
            border-radius: 5px;
            padding: 10px;
            margin: 15px 0;
            font-size: 11px;
        }
    </style>
</head>

<body>
    <!-- Print Button -->
    <button onclick="window.print()" class="print-button">🖨️ Print Laporan</button>

    <!-- Header -->
    <div class="header">
        <h1>Laporan Keuangan Rumah Quran Al-Fajar</h1>
        
        <!-- ENHANCED PERIOD DISPLAY -->
        <div class="period-highlight {{ isset($isAllYears) && $isAllYears ? 'period-all-years' : '' }}">
            <h2>
                @if(isset($isAllYears) && $isAllYears)
                    📊 {{ $periodText ?? 'Semua Periode' }}
                @else
                    📅 Periode: {{ $periodText ?? ('Tahun ' . ($year ?? date('Y'))) }}
                @endif
            </h2>
        </div>
        
        <p>Tanggal Cetak: {{ now()->format('d F Y H:i') }} WIB</p>
        
        <!-- Data Range Info -->
        <div class="data-info">
            @if(isset($isAllYears) && $isAllYears)
                <strong> Laporan Komprehensif:</strong> Menampilkan seluruh data keuangan sejak awal beroperasi hingga {{ now()->format('d F Y') }}
            @elseif(isset($month) && $month)
                <strong> Laporan Bulanan:</strong> Data transaksi bulan {{ DateTime::createFromFormat('!m', $month)->format('F') }} {{ $year ?? date('Y') }}
            @else
                <strong> Laporan Tahunan:</strong> Data transaksi tahun {{ $year ?? date('Y') }}
            @endif
        </div>
    </div>

    <!-- Rest of the content remains the same... -->
    <!-- Laporan Pemasukan SPP - RINGKAS PERBULAN -->
    <table class="report-table">
        <thead>
            <tr class="section-header">
                <th colspan="5">PEMASUKAN SPP (RINGKASAN BULANAN)</th>
            </tr>
            <tr>
                <th class="number-col">No.</th>
                <th class="date-col">Periode</th>
                <th class="description-col">Uraian</th>
                <th class="amount-col">Masuk (Rp)</th>
                <th class="amount-col">Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @if(isset($sppPayments) && $sppPayments->count() > 0)
                @php 
                    $runningBalance = 0; 
                    $sppPaidOnly = $sppPayments->where('payment_status', 'paid')->sortBy('payment_date');
                    $no = 1;
                    
                    // GROUP SPP BY MONTH-YEAR
                    $sppByMonth = $sppPaidOnly->groupBy(function ($payment) {
                        if ($payment->payment_date) {
                            return $payment->payment_date->format('Y-m');
                        } elseif ($payment->due_date) {
                            return $payment->due_date->format('Y-m');
                        } else {
                           return 'unknown';
                       }
                   })->sortKeys();
               @endphp
               
               @foreach($sppByMonth as $monthKey => $monthPayments)
                   @php 
                       $monthAmount = $monthPayments->sum('amount');
                       $runningBalance += $monthAmount;
                       $monthName = $monthKey !== 'unknown' ? \Carbon\Carbon::createFromFormat('Y-m', $monthKey)->format('F Y') : 'Unknown';
                       $studentCount = $monthPayments->count();
                   @endphp
                   <tr>
                       <td class="number-col">{{ $no++ }}</td>
                       <td class="date-col">{{ $monthName }}</td>
                       <td>SPP {{ $monthName }} - {{ $studentCount }} siswa</td>
                       <td class="amount-col amount">{{ number_format($monthAmount, 0, ',', '.') }}</td>
                       <td class="amount-col amount">{{ number_format($runningBalance, 0, ',', '.') }}</td>
                   </tr>
               @endforeach
               
               <tr class="total-row">
                   <td class="number-col"></td>
                   <td class="date-col"></td>
                   <td><strong>TOTAL PEMASUKAN SPP</strong></td>
                   <td class="amount-col amount"><strong>{{ number_format($sppPaidOnly->sum('amount'), 0, ',', '.') }}</strong></td>
                   <td class="amount-col amount"><strong>{{ number_format($runningBalance, 0, ',', '.') }}</strong></td>
               </tr>
           @else
               <tr>
                   <td colspan="5" class="no-data">Tidak ada pembayaran SPP untuk periode ini</td>
               </tr>
           @endif
       </tbody>
   </table>

   <!-- Laporan Donasi - RINGKAS PERBULAN -->
   <table class="report-table">
       <thead>
           <tr class="section-header">
               <th colspan="5">DONASI (RINGKASAN BULANAN)</th>
           </tr>
           <tr>
               <th class="number-col">No.</th>
               <th class="date-col">Periode</th>
               <th class="description-col">Uraian</th>
               <th class="amount-col">Masuk (Rp)</th>
               <th class="amount-col">Saldo (Rp)</th>
           </tr>
       </thead>
       <tbody>
           @if(isset($donations) && $donations->count() > 0)
               @php 
                   $sppTotal = isset($sppPayments) ? $sppPayments->where('payment_status', 'paid')->sum('amount') : 0;
                   $donationBalance = $sppTotal;
                   $no = 1;
                   
                   // GROUP DONATIONS BY MONTH-YEAR
                   $donationsByMonth = $donations->groupBy(function ($donation) {
                       return $donation->donation_date ? $donation->donation_date->format('Y-m') : 'unknown';
                   })->sortKeys();
               @endphp
               
               @foreach($donationsByMonth as $monthKey => $monthDonations)
                   @php 
                       $monthAmount = $monthDonations->sum('amount');
                       $donationBalance += $monthAmount;
                       $monthName = $monthKey !== 'unknown' ? \Carbon\Carbon::createFromFormat('Y-m', $monthKey)->format('F Y') : 'Unknown';
                       $donorCount = $monthDonations->count();
                   @endphp
                   <tr>
                       <td class="number-col">{{ $no++ }}</td>
                       <td class="date-col">{{ $monthName }}</td>
                       <td>Donasi {{ $monthName }} - {{ $donorCount }} donatur</td>
                       <td class="amount-col amount">{{ number_format($monthAmount, 0, ',', '.') }}</td>
                       <td class="amount-col amount">{{ number_format($donationBalance, 0, ',', '.') }}</td>
                   </tr>
               @endforeach
               
               <tr class="total-row">
                   <td class="number-col"></td>
                   <td class="date-col"></td>
                   <td><strong>TOTAL DONASI</strong></td>
                   <td class="amount-col amount"><strong>{{ number_format($donations->sum('amount'), 0, ',', '.') }}</strong></td>
                   <td class="amount-col amount"><strong>{{ number_format($donationBalance, 0, ',', '.') }}</strong></td>
               </tr>
           @else
               <tr>
                   <td colspan="5" class="no-data">Tidak ada donasi untuk periode ini</td>
               </tr>
           @endif
       </tbody>
   </table>

   <!-- Laporan Pengeluaran - RINGKAS PERBULAN -->
   <table class="report-table">
       <thead>
           <tr class="section-header">
               <th colspan="5">PENGELUARAN (RINGKASAN BULANAN)</th>
           </tr>
           <tr>
               <th class="number-col">No.</th>
               <th class="date-col">Periode</th>
               <th class="description-col">Uraian</th>
               <th class="amount-col">Keluar (Rp)</th>
               <th class="amount-col">Saldo (Rp)</th>
           </tr>
       </thead>
       <tbody>
           @if(isset($expenses) && $expenses->count() > 0)
               @php 
                   $totalIncome = (isset($sppPayments) ? $sppPayments->where('payment_status', 'paid')->sum('amount') : 0) + (isset($donations) ? $donations->sum('amount') : 0);
                   $expenseBalance = $totalIncome;
                   $no = 1;
                   
                   // GROUP EXPENSES BY MONTH-YEAR
                   $expensesByMonth = $expenses->groupBy(function ($expense) {
                       return $expense->expense_date ? $expense->expense_date->format('Y-m') : 'unknown';
                   })->sortKeys();
               @endphp
               
               @foreach($expensesByMonth as $monthKey => $monthExpenses)
                   @php 
                       $monthAmount = $monthExpenses->sum('amount');
                       $expenseBalance -= $monthAmount;
                       $monthName = $monthKey !== 'unknown' ? \Carbon\Carbon::createFromFormat('Y-m', $monthKey)->format('F Y') : 'Unknown';
                       $expenseCount = $monthExpenses->count();
                   @endphp
                   <tr>
                       <td class="number-col">{{ $no++ }}</td>
                       <td class="date-col">{{ $monthName }}</td>
                       <td>Pengeluaran {{ $monthName }} - {{ $expenseCount }} transaksi</td>
                       <td class="amount-col amount">{{ number_format($monthAmount, 0, ',', '.') }}</td>
                       <td class="amount-col amount">{{ number_format($expenseBalance, 0, ',', '.') }}</td>
                   </tr>
               @endforeach
               
               <tr class="total-row">
                   <td class="number-col"></td>
                   <td class="date-col"></td>
                   <td><strong>TOTAL PENGELUARAN</strong></td>
                   <td class="amount-col amount"><strong>{{ number_format($expenses->sum('amount'), 0, ',', '.') }}</strong></td>
                   <td class="amount-col amount"><strong>{{ number_format($expenseBalance, 0, ',', '.') }}</strong></td>
               </tr>
           @else
               <tr>
                   <td colspan="5" class="no-data">Tidak ada pengeluaran untuk periode ini</td>
               </tr>
           @endif
       </tbody>
   </table>

   <!-- Ringkasan Keuangan -->
   <table class="summary-table report-table">
       <thead>
           <tr class="section-header">
               <th colspan="2">RINGKASAN KEUANGAN</th>
           </tr>
       </thead>
       <tbody>
           <tr>
               <td><strong>Total Pemasukan SPP</strong></td>
               <td class="amount-col amount"><strong>{{ number_format(isset($sppPayments) ? $sppPayments->where('payment_status', 'paid')->sum('amount') : 0, 0, ',', '.') }}</strong></td>
           </tr>
           <tr>
               <td><strong>Total Donasi</strong></td>
               <td class="amount-col amount"><strong>{{ number_format(isset($donations) ? $donations->sum('amount') : 0, 0, ',', '.') }}</strong></td>
           </tr>
           <tr>
               <td><strong>Total Pemasukan</strong></td>
               <td class="amount-col amount"><strong>{{ number_format($totalIncome ?? 0, 0, ',', '.') }}</strong></td>
           </tr>
           <tr>
               <td><strong>Total Pengeluaran</strong></td>
               <td class="amount-col amount"><strong>{{ number_format(isset($expenses) ? $expenses->sum('amount') : 0, 0, ',', '.') }}</strong></td>
           </tr>
           <tr class="total-row">
               <td><strong>SALDO AKHIR</strong></td>
               <td class="amount-col amount"><strong>{{ number_format($cashBalance ?? 0, 0, ',', '.') }}</strong></td>
           </tr>
       </tbody>
   </table>

   <!-- Enhanced Summary for All Years Report -->
   @if(isset($isAllYears) && $isAllYears)
       <div class="data-info">
           <strong>📊 Statistik Lengkap:</strong><br>
           • Periode Data: 
           @if(isset($sppPayments) && $sppPayments->count() > 0)
               {{ $sppPayments->min('payment_date')?->format('F Y') ?? 'Tidak ada data' }} - {{ $sppPayments->max('payment_date')?->format('F Y') ?? now()->format('F Y') }}
           @else
               Belum ada data transaksi
           @endif
           <br>
           • Total Siswa yang Pernah Bayar SPP: {{ isset($sppPayments) ? $sppPayments->pluck('student_id')->unique()->count() : 0 }} siswa<br>
           • Total Donatur: {{ isset($donations) ? $donations->pluck('donor_name')->unique()->count() : 0 }} orang<br>
           • Total Transaksi: {{ (isset($sppPayments) ? $sppPayments->count() : 0) + (isset($donations) ? $donations->count() : 0) + (isset($expenses) ? $expenses->count() : 0) }} transaksi
       </div>
   @endif

   <!-- Signature Section -->
   <div class="signature-section">
       <div class="signature-box">
           <p>Duri, {{ now()->format('d F Y') }}</p>
           <br><br><br>
           <div class="signature-line">
               <strong>Mudir</strong><br>
               Rumah Quran Al-Fajar
           </div>
       </div>
   </div>

   <script>
       // Enhanced functionality for period-specific print
       document.addEventListener('DOMContentLoaded', function() {
           const isAllYears = {{ isset($isAllYears) && $isAllYears ? 'true' : 'false' }};
           const period = '{{ $periodText ?? "" }}';
           
           console.log('📊 Laporan Keuangan Mudir siap untuk dicetak');
           console.log('📅 Periode: ' + period);
           
           if (isAllYears) {
               console.log('🗓️ Menampilkan laporan lengkap semua tahun');
               // Add print optimization for large reports
               if (window.matchMedia) {
                   const mediaQueryList = window.matchMedia('print');
                   mediaQueryList.addListener(function(mql) {
                       if (mql.matches) {
                           console.log('🖨️ Printing all years report...');
                       }
                   });
               }
           } else {
               console.log('📊 Menampilkan laporan periode tertentu');
           }
           
           // Set document title for better file naming when saving as PDF
           document.title = `Laporan_Keuangan_${period.replace(/ /g, '_')}_${new Date().toISOString().slice(0, 10)}`;
       });

       // Auto-print functionality (optional - remove if not needed)
       const urlParams = new URLSearchParams(window.location.search);
       if (urlParams.get('auto_print') === 'true') {
           window.onload = function() {
               setTimeout(() => {
                   window.print();
               }, 1000);
           };
       }
   </script>
</body>
</html>