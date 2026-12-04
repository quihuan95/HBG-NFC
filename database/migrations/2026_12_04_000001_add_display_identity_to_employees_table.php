<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('display_name', 150)->nullable()->after('name');
            $table->string('display_job_title', 190)->nullable()->after('job_title');
        });

        $displayIdentities = [
            'HBG00154' => ['Đặng Đình Thiền', "Quản lý Sự kiện\nEvent Manager"],
            'HBG00145' => ['Đinh Tuấn Hải', 'Chuyên viên Sale Sự kiện'],
            'HBG00346' => ['Phan Thành Hưng', 'Chuyên viên Sale Sự kiện'],
            'HBG01097' => ['Lê Văn Dũng', 'Event Specialist/Event Sale Deputy Manager'],
            'HBG00105' => ['Vũ Thị Phương', 'Sale Manager'],
            'HBG00079' => ['Phan Tiến Quyết', 'Giám đốc TTTB'],
            'HBG00106' => ['Thái Hải Anh', 'Sale Manager'],
            'HBG00108' => ['Quyen Luu', 'Chuyên viên Sale Sự kiện'],
            'HBG00107' => ['Mai Hường', 'Sales Manager'],
            'HBG00109' => ['Phạm Thị Lệ Thu', 'Chuyên viên Sale'],
            'HBG00135' => ['Thắm Windy', 'MICE & TOUR SALE EXECUTIVE'],
            'HBG00965' => ['Hoang Long', 'Chuyên viên Sale'],
            'HBG00132' => ['Đỗ Quốc Huy', 'Chuyên viên Sale'],
            'HBG00121' => ['Nguyễn Hồng Nhung', 'Chuyên viên Sale'],
            'HBG00122' => ['Nguyễn Mai Anh', 'Chuyên viên Sale'],
            'HBG00124' => ['Ms. Hương Trầm', 'Transport Manager'],
            'HBG00112' => ['Bạch Thu Hường', 'Chuyên viên Sale Sự kiện'],
            'HBG00162' => ['Đinh Thị Thanh Nhàn', 'Giám đốc Khu vực'],
            'HBG00169' => ['Võ Thành Đồng', "Phó phòng kinh doanh\nDeputy Head of Sale"],
            'HBG00555' => ['Đinh Tiến Chiến', "Chuyên viên kinh doanh\nSales Executive"],
            'HBG00991' => ["Hà Điền Liên Hương\nVenessa Ha", "Event Consultant\nEvent Concept & Production"],
            'HBG01118' => ['Nguyễn Mạnh Dũng', "Chuyên viên kinh doanh\nSales Executive"],
            'HBG01158' => ['Trần Bình Minh', "Chuyên viên kinh doanh\nSales Executive"],
            'HBG00430' => ['Lê Kim Nhân', "Phó phòng kinh doanh\nDeputy Head of Sales"],
            'HBG00200' => ['Đổng Mạnh Huy', "Chuyên viên kinh doanh\nSales Executive"],
            'HBG01536' => ['Đặng Ngọc Thịnh', "Chuyên viên kinh doanh\nSales Executive"],
            'HBG00223' => ['JOHN LÊ', 'Phó Giám đốc chi nhánh'],
            'HBG00720' => ['TRUNG NGÔ', 'Chuyên viên Sales Sự kiện'],
            'HBG00832' => ['DIỄM MY PHẠM', 'Nhân viên Sales Sự kiện'],
            'HBG00764' => ['NHÃ BÌNH', 'Nhân viên Sales Sự kiện'],
            'HBG00222' => ['KIM TRUNG', 'TBP. TOUR - MICE'],
            'HBG00368' => ['GIÃNG HUỲNH NHƯ', 'Nhân viên Sales Tour Mice'],
        ];

        foreach ($displayIdentities as $code => [$displayName, $displayJobTitle]) {
            DB::table('employees')
                ->where('code', $code)
                ->update([
                    'display_name' => $displayName,
                    'display_job_title' => $displayJobTitle,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['display_name', 'display_job_title']);
        });
    }
};
