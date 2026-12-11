<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Database level error log.
 *
 * Tabel db_error_logs diisi oleh TRIGGER di database (bukan oleh kode aplikasi), jadi perubahan data
 * yang tidak wajar tetap tercatat walaupun dilakukan lewat phpMyAdmin, SQL manual, seeder, atau job.
 * Semua trigger bertipe AFTER dan hanya mencatat (tidak memblokir), supaya alur aplikasi yang sah
 * tidak terganggu.
 *
 * Database tidak bisa menjalankan trigger ketika sebuah query gagal, jadi yang dicatat di sini adalah
 * data yang melanggar aturan bisnis (data-level error).
 */
return new class extends Migration
{
    private const TRIGGERS = [
        'trg_orders_ai_price',
        'trg_orders_au_status',
        'trg_orders_au_no_payment',
        'trg_orders_ad_deleted',
        'trg_payments_au_amount',
        'trg_users_au_role',
    ];

    public function up(): void
    {
        Schema::create('db_error_logs', function (Blueprint $table) {
            $table->id();
            $table->string('level', 10);                    // WARNING atau ERROR
            $table->string('event', 50);                    // contoh: ORDER_STATUS_ILLEGAL
            $table->string('table_name', 50)->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->string('message', 255);
            $table->text('old_data')->nullable();           // JSON
            $table->text('new_data')->nullable();           // JSON
            $table->string('db_user', 100)->nullable();     // CURRENT_USER() (hanya MySQL)
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
            $table->index('event');
            // Sengaja tanpa foreign key: log harus tetap ada walaupun baris aslinya dihapus.
        });

        $driver = DB::getDriverName();

        try {
            foreach ($driver === 'mysql' || $driver === 'mariadb' ? $this->mysqlTriggers() : $this->sqliteTriggers() as $sql) {
                DB::unprepared($sql);
            }
        } catch (Throwable $e) {
            // Akun database tanpa hak TRIGGER (atau binary log aktif tanpa SUPER) tidak boleh membuat
            // deploy gagal. Tabel log tetap dibuat; trigger bisa dipasang ulang setelah hak diberikan.
            Log::warning('Trigger db_error_logs gagal dipasang: '.$e->getMessage());
        }
    }

    public function down(): void
    {
        foreach (self::TRIGGERS as $name) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
        }

        Schema::dropIfExists('db_error_logs');
    }

    /**
     * @return list<string>
     */
    private function mysqlTriggers(): array
    {
        // Pasang ulang dengan aman kalau migrasi pernah setengah jalan
        $drop = array_map(fn ($n) => "DROP TRIGGER IF EXISTS {$n}", self::TRIGGERS);

        return array_merge($drop, [
            // 1) Pesanan baru dengan harga jual <= 0 atau di bawah harga modal
            <<<'SQL'
CREATE TRIGGER trg_orders_ai_price AFTER INSERT ON orders FOR EACH ROW
BEGIN
    IF NEW.price <= 0 OR NEW.price < NEW.cost_price THEN
        INSERT INTO db_error_logs (level, event, table_name, record_id, message, new_data, db_user)
        VALUES ('WARNING', 'ORDER_PRICE_INVALID', 'orders', NEW.id,
                'Harga jual pesanan nol atau di bawah harga modal.',
                JSON_OBJECT('order_code', NEW.order_code, 'price', NEW.price, 'cost_price', NEW.cost_price),
                CURRENT_USER());
    END IF;
END
SQL,
            // 2) Perubahan status yang tidak wajar: dari status akhir (success / expired) atau kembali ke pending
            <<<'SQL'
CREATE TRIGGER trg_orders_au_status AFTER UPDATE ON orders FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status
       AND (OLD.status IN ('success', 'expired') OR NEW.status = 'pending') THEN
        INSERT INTO db_error_logs (level, event, table_name, record_id, message, old_data, new_data, db_user)
        VALUES ('ERROR', 'ORDER_STATUS_ILLEGAL', 'orders', NEW.id,
                'Perubahan status pesanan tidak wajar.',
                JSON_OBJECT('order_code', OLD.order_code, 'status', OLD.status),
                JSON_OBJECT('order_code', NEW.order_code, 'status', NEW.status),
                CURRENT_USER());
    END IF;
END
SQL,
            // 3) Pesanan menjadi paid / processing / success padahal tidak ada pembayaran berstatus paid
            <<<'SQL'
CREATE TRIGGER trg_orders_au_no_payment AFTER UPDATE ON orders FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status
       AND NEW.status IN ('paid', 'processing', 'success')
       AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = NEW.id AND status = 'paid') THEN
        INSERT INTO db_error_logs (level, event, table_name, record_id, message, old_data, new_data, db_user)
        VALUES ('ERROR', 'ORDER_WITHOUT_PAYMENT', 'orders', NEW.id,
                'Pesanan berstatus dibayar/diproses/berhasil tanpa pembayaran paid.',
                JSON_OBJECT('order_code', OLD.order_code, 'status', OLD.status),
                JSON_OBJECT('order_code', NEW.order_code, 'status', NEW.status),
                CURRENT_USER());
    END IF;
END
SQL,
            // 4) Pesanan dihapus (aplikasi tidak punya fitur hapus pesanan)
            <<<'SQL'
CREATE TRIGGER trg_orders_ad_deleted AFTER DELETE ON orders FOR EACH ROW
BEGIN
    INSERT INTO db_error_logs (level, event, table_name, record_id, message, old_data, db_user)
    VALUES ('ERROR', 'ORDER_DELETED', 'orders', OLD.id,
            'Pesanan dihapus dari database.',
            JSON_OBJECT('order_code', OLD.order_code, 'status', OLD.status, 'price', OLD.price),
            CURRENT_USER());
END
SQL,
            // 5) Pembayaran menjadi paid dengan nominal berbeda dari harga pesanan
            <<<'SQL'
CREATE TRIGGER trg_payments_au_amount AFTER UPDATE ON payments FOR EACH ROW
BEGIN
    IF NEW.status = 'paid' AND OLD.status <> 'paid'
       AND NEW.amount <> (SELECT price FROM orders WHERE id = NEW.order_id) THEN
        INSERT INTO db_error_logs (level, event, table_name, record_id, message, new_data, db_user)
        VALUES ('ERROR', 'PAYMENT_AMOUNT_MISMATCH', 'payments', NEW.id,
                'Nominal pembayaran paid tidak sama dengan harga pesanan.',
                JSON_OBJECT('order_id', NEW.order_id, 'amount', NEW.amount),
                CURRENT_USER());
    END IF;
END
SQL,
            // 6) Kolom role pada users berubah
            <<<'SQL'
CREATE TRIGGER trg_users_au_role AFTER UPDATE ON users FOR EACH ROW
BEGIN
    IF OLD.role <> NEW.role THEN
        INSERT INTO db_error_logs (level, event, table_name, record_id, message, old_data, new_data, db_user)
        VALUES ('WARNING', 'USER_ROLE_CHANGED', 'users', NEW.id,
                'Role akun diubah.',
                JSON_OBJECT('email', OLD.email, 'role', OLD.role),
                JSON_OBJECT('email', NEW.email, 'role', NEW.role),
                CURRENT_USER());
    END IF;
END
SQL,
        ]);
    }

    /**
     * @return list<string>
     */
    private function sqliteTriggers(): array
    {
        $drop = array_map(fn ($n) => "DROP TRIGGER IF EXISTS {$n}", self::TRIGGERS);

        return array_merge($drop, [
            <<<'SQL'
CREATE TRIGGER trg_orders_ai_price AFTER INSERT ON orders
WHEN NEW.price <= 0 OR NEW.price < NEW.cost_price
BEGIN
    INSERT INTO db_error_logs (level, event, table_name, record_id, message, new_data)
    VALUES ('WARNING', 'ORDER_PRICE_INVALID', 'orders', NEW.id,
            'Harga jual pesanan nol atau di bawah harga modal.',
            json_object('order_code', NEW.order_code, 'price', NEW.price, 'cost_price', NEW.cost_price));
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_orders_au_status AFTER UPDATE ON orders
WHEN OLD.status <> NEW.status
     AND (OLD.status IN ('success', 'expired') OR NEW.status = 'pending')
BEGIN
    INSERT INTO db_error_logs (level, event, table_name, record_id, message, old_data, new_data)
    VALUES ('ERROR', 'ORDER_STATUS_ILLEGAL', 'orders', NEW.id,
            'Perubahan status pesanan tidak wajar.',
            json_object('order_code', OLD.order_code, 'status', OLD.status),
            json_object('order_code', NEW.order_code, 'status', NEW.status));
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_orders_au_no_payment AFTER UPDATE ON orders
WHEN OLD.status <> NEW.status
     AND NEW.status IN ('paid', 'processing', 'success')
     AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = NEW.id AND status = 'paid')
BEGIN
    INSERT INTO db_error_logs (level, event, table_name, record_id, message, old_data, new_data)
    VALUES ('ERROR', 'ORDER_WITHOUT_PAYMENT', 'orders', NEW.id,
            'Pesanan berstatus dibayar/diproses/berhasil tanpa pembayaran paid.',
            json_object('order_code', OLD.order_code, 'status', OLD.status),
            json_object('order_code', NEW.order_code, 'status', NEW.status));
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_orders_ad_deleted AFTER DELETE ON orders
BEGIN
    INSERT INTO db_error_logs (level, event, table_name, record_id, message, old_data)
    VALUES ('ERROR', 'ORDER_DELETED', 'orders', OLD.id,
            'Pesanan dihapus dari database.',
            json_object('order_code', OLD.order_code, 'status', OLD.status, 'price', OLD.price));
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_payments_au_amount AFTER UPDATE ON payments
WHEN NEW.status = 'paid' AND OLD.status <> 'paid'
     AND NEW.amount <> (SELECT price FROM orders WHERE id = NEW.order_id)
BEGIN
    INSERT INTO db_error_logs (level, event, table_name, record_id, message, new_data)
    VALUES ('ERROR', 'PAYMENT_AMOUNT_MISMATCH', 'payments', NEW.id,
            'Nominal pembayaran paid tidak sama dengan harga pesanan.',
            json_object('order_id', NEW.order_id, 'amount', NEW.amount));
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_users_au_role AFTER UPDATE ON users
WHEN OLD.role <> NEW.role
BEGIN
    INSERT INTO db_error_logs (level, event, table_name, record_id, message, old_data, new_data)
    VALUES ('WARNING', 'USER_ROLE_CHANGED', 'users', NEW.id,
            'Role akun diubah.',
            json_object('email', OLD.email, 'role', OLD.role),
            json_object('email', NEW.email, 'role', NEW.role));
END
SQL,
        ]);
    }
};
