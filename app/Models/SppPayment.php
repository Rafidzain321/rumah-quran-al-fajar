<?php
// app/Models/SppPayment.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class SppPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id', 
        'month_year', 
        'amount', 
        'due_date', 
        'status', 
        'payment_status',
        'payment_date',
        'notes',
        'auto_generated',
        'bill_generated_date',
        'is_active'
    ];

    protected $casts = [
        'due_date' => 'date',
        'payment_date' => 'datetime',
        'bill_generated_date' => 'datetime',
        'amount' => 'decimal:2',
        'auto_generated' => 'boolean',
        'is_active' => 'boolean'
    ];

    // Constants untuk status
    const STATUS_BELUM_LUNAS = 'Belum Lunas';
    const STATUS_LUNAS = 'Lunas';
    
    // Constants untuk payment_status
    const PAYMENT_STATUS_PENDING = 'pending';
    const PAYMENT_STATUS_PAID = 'paid';

    // Relationship dengan student
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // Check if overdue
    public function isOverdue()
    {
        return $this->payment_status === self::PAYMENT_STATUS_PENDING && $this->due_date < now();
    }

    // Check if paid
    public function isPaid()
    {
        return $this->payment_status === self::PAYMENT_STATUS_PAID;
    }

    // Get status badge class berdasarkan payment_status
    public function getStatusBadgeClassAttribute()
    {
        switch ($this->payment_status) {
            case self::PAYMENT_STATUS_PAID:
                return 'success';
            case self::PAYMENT_STATUS_PENDING:
                return $this->isOverdue() ? 'danger' : 'warning';
            default:
                return 'secondary';
        }
    }

    // Get formatted amount
    public function getFormattedAmountAttribute()
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    // Get formatted month year
    public function getFormattedMonthYearAttribute()
    {
        try {
            // Handle both formats: "2025-07" and "July 2025"
            if (preg_match('/^\d{4}-\d{2}$/', $this->month_year)) {
                // Format: "2025-07"
                return Carbon::createFromFormat('Y-m', $this->month_year)->format('F Y');
            } else {
                // Format: "July 2025" (already formatted)
                return $this->month_year;
            }
        } catch (\Exception $e) {
            return $this->month_year; // Return as-is if parsing fails
        }
    }

    // FIXED: Get days until due date with proper formatting
    public function getDaysUntilDueAttribute()
    {
        if ($this->isPaid()) {
            return null;
        }
        
        $daysUntil = now()->diffInDays($this->due_date, false);
        
        // Bulatkan ke integer dan hilangkan desimal
        return (int) round($daysUntil);
    }

    // FIXED: Get formatted days until due with proper text
    public function getDaysUntilDueTextAttribute()
    {
        if ($this->isPaid()) {
            return 'Sudah dibayar';
        }
        
        $daysUntil = $this->days_until_due;
        
        if ($daysUntil === null) {
            return '-';
        }
        
        if ($daysUntil < 0) {
            $overdueDays = abs($daysUntil);
            return "Terlambat {$overdueDays} hari";
        } elseif ($daysUntil === 0) {
            return 'Jatuh tempo hari ini';
        } else {
            return "{$daysUntil} hari lagi";
        }
    }

    // FIXED: Check if due in X days (for WhatsApp reminders)
    public function isDueInDays($days = 3)
    {
        if ($this->isPaid()) {
            return false;
        }
        
        $daysUntilDue = $this->days_until_due;
        return $daysUntilDue !== null && $daysUntilDue <= $days && $daysUntilDue >= 0;
    }

    // Get status text for display
    public function getStatusTextAttribute()
    {
        if ($this->isPaid()) {
            return 'Lunas';
        }
        
        if ($this->isOverdue()) {
            return 'Terlambat';
        }
        
        return 'Pending';
    }

    // Get status color for UI
    public function getStatusColorAttribute()
    {
        if ($this->isPaid()) {
            return 'success';
        }
        
        if ($this->isOverdue()) {
            return 'danger';
        }
        
        $daysUntil = $this->days_until_due;
        if ($daysUntil <= 3) {
            return 'warning';
        }
        
        return 'info';
    }

    // Scope for filtering
    public function scopePaid($query)
    {
        return $query->where('payment_status', self::PAYMENT_STATUS_PAID);
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', self::PAYMENT_STATUS_PENDING);
    }

    public function scopeOverdue($query)
    {
        return $query->where('payment_status', self::PAYMENT_STATUS_PENDING)
                    ->where('due_date', '<', now());
    }

    public function scopeForMonth($query, $monthYear)
    {
        return $query->where('month_year', $monthYear);
    }

    public function scopeForStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeDueWithinDays($query, $days = 3)
    {
        return $query->where('payment_status', self::PAYMENT_STATUS_PENDING)
                    ->whereBetween('due_date', [
                        now(),
                        now()->addDays($days)
                    ]);
    }

    // Static method to get available statuses
    public static function getPaymentStatuses()
    {
        return [
            self::PAYMENT_STATUS_PENDING => 'Pending',
            self::PAYMENT_STATUS_PAID => 'Paid'
        ];
    }

    // Method to mark as paid
    public function markAsPaid()
    {
        $this->update([
            'payment_status' => self::PAYMENT_STATUS_PAID,
            'status' => self::STATUS_LUNAS,
            'payment_date' => now()
        ]);
    }

    // Method to mark as unpaid
    public function markAsUnpaid()
    {
        $this->update([
            'payment_status' => self::PAYMENT_STATUS_PENDING,
            'status' => self::STATUS_BELUM_LUNAS,
            'payment_date' => null
        ]);
    }
}