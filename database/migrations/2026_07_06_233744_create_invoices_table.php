<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            // Autogenerado FAC-{YYYY}-{NNN}, secuencial por año. Ver
            // InvoiceObserver::creating() / Invoice::nextCodeFor().
            $table->string('code')->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();

            // Snapshot denormalizado de los datos del cliente al momento de
            // emitir la factura (la spec pide capturarlos, no referenciarlos
            // en vivo — si el cliente cambia de dirección después, la factura
            // ya emitida no debe cambiar).
            $table->string('client_name');
            $table->string('client_tax_id');
            $table->string('client_address');
            $table->string('client_city');
            $table->string('client_phone');
            $table->string('client_email');
            $table->string('client_country');

            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->enum('payment_method', ['transferencia', 'efectivo', 'tarjeta', 'otro']);
            $table->enum('currency', ['USD', 'MXN', 'COP', 'EUR']);
            // vencida se marca automáticamente vía scheduler diario (fase
            // posterior) cuando pendiente + due_date pasada. anulada es la
            // alternativa recomendada a eliminar.
            $table->enum('status', ['pagada', 'pendiente', 'vencida', 'en_progreso', 'anulada'])->default('pendiente');
            // Cacheado: recalculado por InvoiceItemObserver cada vez que
            // cambian los items de la factura. Ver Invoice::recalculateTotal().
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
