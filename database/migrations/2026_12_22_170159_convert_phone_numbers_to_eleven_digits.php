<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tables and the key/value rows whose phone numbers become 11 digits.
     *
     * @var array<int, string>
     */
    private const TABLES = ['consultations', 'contact_messages', 'users'];

    /**
     * Rewrite saved numbers like "+880 1712-345678" as "01712345678". Numbers
     * that are not Bangladeshi mobile numbers are left as they are.
     */
    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::table($table)->whereNotNull('phone')->select(['id', 'phone'])->orderBy('id')->each(function (object $row) use ($table): void {
                $phone = $this->elevenDigits($row->phone);

                if ($phone !== null && $phone !== $row->phone) {
                    DB::table($table)->where('id', $row->id)->update(['phone' => $phone]);
                }
            });
        }

        $sitePhone = DB::table('settings')->where('key', 'phone')->value('value');

        if (is_string($sitePhone) && ($phone = $this->elevenDigits($sitePhone)) !== null) {
            DB::table('settings')->where('key', 'phone')->update(['value' => $phone]);
        }
    }

    /**
     * The numbers stay 11 digits; the old formatting is not needed.
     */
    public function down(): void
    {
        //
    }

    private function elevenDigits(string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (strlen($digits) === 13 && str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/^01[3-9][0-9]{8}$/', $digits) === 1 ? $digits : null;
    }
};
