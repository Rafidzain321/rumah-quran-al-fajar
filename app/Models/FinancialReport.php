<?php
// app/Models/FinancialReport.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'period',
        'total_income',
        'total_expense',
        'net_income',
        'report_date',
    ];

    protected $casts = [
        'report_date' => 'date',
        'total_income' => 'decimal:2',
        'total_expense' => 'decimal:2',
        'net_income' => 'decimal:2',
    ];
}