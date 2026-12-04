<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NfcCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_dashboard(): void
    {
        $response = $this->get('/admin/employees');
        $response->assertRedirect('/admin/login');
    }

    public function test_employee_index_uses_the_project_paginator(): void
    {
        $admin = User::factory()->create();

        foreach (range(1, 34) as $index) {
            Employee::create([
                'code' => sprintf('PAGE%03d', $index),
                'name' => "Nhân viên {$index}",
                'active' => true,
            ]);
        }

        $response = $this->actingAs($admin)->get('/admin/employees');

        $response->assertOk();
        $response->assertSee('class="pagination"', false);
        $response->assertSee('Hiển thị 1–15 / 34 kết quả');
        $response->assertSee('?page=2', false);
        $response->assertDontSee('<svg', false);
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@thehbg.com',
            'password' => bcrypt('password12345'),
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'admin@thehbg.com',
            'password' => 'password12345',
        ]);

        $response->assertRedirect('/admin/employees');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@thehbg.com',
            'password' => bcrypt('password12345'),
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => 'admin@thehbg.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_create_employee(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->post('/admin/employees', [
            'code' => 'hbg001',
            'name' => 'Nguyễn Văn A',
            'display_name' => 'Anthony Nguyễn',
            'job_title' => 'Trưởng phòng Kỹ thuật',
            'display_job_title' => 'Technical Director',
            'department' => 'Công nghệ',
            'email' => 'a.nguyen@thehbg.com',
            'phone' => '0901234567',
            'zalo' => '0901234567',
            'facebook' => 'nguyenvana.hbg',
            'whatsapp' => '0901234567',
            'linkedin' => 'nguyenvana',
            'website' => 'https://thehbg.com',
            'bio' => 'Kỹ sư phần mềm cao cấp',
            'active' => '1',
        ]);

        $employee = Employee::first();
        $this->assertNotNull($employee);
        $this->assertEquals('HBG001', $employee->code);
        $this->assertEquals('Nguyễn Văn A', $employee->name);
        $this->assertEquals('Anthony Nguyễn', $employee->display_name);
        $this->assertEquals('Technical Director', $employee->display_job_title);
        $this->assertEquals('nguyenvana.hbg', $employee->facebook);
        $this->assertEquals('0901234567', $employee->whatsapp);
        $this->assertEquals('nguyenvana', $employee->linkedin);
        $response->assertRedirect(route('admin.employees.edit', $employee));
    }

    public function test_employee_code_rejects_reserved_keywords(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->post('/admin/employees', [
            'code' => 'admin-boss',
            'name' => 'Admin Boss',
            'active' => '1',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertEquals(0, Employee::count());
    }

    public function test_public_card_is_accessible_when_active(): void
    {
        $employee = Employee::create([
            'code' => 'HBG001',
            'name' => 'Nguyễn Văn A',
            'job_title' => 'Giám đốc Điều hành',
            'department' => 'Ban Giám Đốc',
            'email' => 'ceo@thehbg.com',
            'phone' => '+84901234567',
            'zalo' => '0901234567',
            'facebook' => 'hbg.ceo',
            'whatsapp' => '0901234567',
            'linkedin' => 'hbg-ceo',
            'active' => true,
        ]);

        $response = $this->get('/HBG001');
        $response->assertStatus(200);
        $response->assertSee('Nguyễn Văn A');
        $response->assertSee('Giám đốc Điều hành');
        $response->assertSee('Ban Giám Đốc');
        $response->assertSee('https://zalo.me/0901234567');
        $response->assertSee('https://facebook.com/hbg.ceo');
        $response->assertSee('https://wa.me/84901234567');
        $response->assertSee('https://linkedin.com/in/hbg-ceo');
    }

    public function test_public_card_and_vcard_prefer_display_identity(): void
    {
        Employee::create([
            'code' => 'HBGDISPLAY',
            'name' => 'Nguyễn Văn Nội Bộ',
            'display_name' => "Anthony Nguyễn\nTony Nguyen",
            'job_title' => 'Chuyên viên kinh doanh',
            'display_job_title' => "Sales Director\nBusiness Development",
            'active' => true,
        ]);

        $card = $this->get('/HBGDISPLAY');
        $card->assertOk();
        $card->assertSee("Anthony Nguyễn\nTony Nguyen");
        $card->assertSee("Sales Director\nBusiness Development");
        $card->assertDontSee('Nguyễn Văn Nội Bộ');
        $card->assertDontSee('Chuyên viên kinh doanh');

        $vcard = $this->get('/HBGDISPLAY?download=vcard');
        $vcard->assertOk();
        $this->assertStringContainsString('FN:Anthony Nguyễn\\nTony Nguyen', $vcard->getContent());
        $this->assertStringContainsString('TITLE:Sales Director\\nBusiness Development', $vcard->getContent());
    }

    public function test_public_card_returns_404_when_inactive(): void
    {
        Employee::create([
            'code' => 'HBG002',
            'name' => 'Trần Văn B',
            'active' => false,
        ]);

        $response = $this->get('/HBG002');
        $response->assertStatus(404);
    }

    public function test_vcard_download_returns_vcf(): void
    {
        Employee::create([
            'code' => 'HBG003',
            'name' => 'Lê Thị C',
            'job_title' => 'Chuyên viên Nhân sự',
            'email' => 'c.le@thehbg.com',
            'phone' => '0912345678',
            'facebook' => 'lethic',
            'whatsapp' => '0912345678',
            'linkedin' => 'le-thi-c',
            'active' => true,
        ]);

        $response = $this->get('/HBG003?download=vcard');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/vcard; charset=utf-8');
        $this->assertStringContainsString('BEGIN:VCARD', $response->getContent());
        $this->assertStringContainsString('FN:Lê Thị C', $response->getContent());
        $this->assertStringContainsString('X-SOCIALPROFILE;TYPE=facebook:https://facebook.com/lethic', $response->getContent());
        $this->assertStringContainsString('X-SOCIALPROFILE;TYPE=whatsapp:https://wa.me/84912345678', $response->getContent());
        $this->assertStringContainsString('X-SOCIALPROFILE;TYPE=linkedin:https://linkedin.com/in/le-thi-c', $response->getContent());
        $this->assertStringContainsString('END:VCARD', $response->getContent());
    }

    public function test_public_card_renders_with_minimal_data(): void
    {
        Employee::create([
            'code' => 'HBG004',
            'name' => 'Hoàng Văn D',
            'active' => true,
        ]);

        $response = $this->get('/HBG004');
        $response->assertStatus(200);
        $response->assertSee('Hoàng Văn D');
        $response->assertSee('H'); // Initials
    }

    public function test_admin_can_update_employee_social_links(): void
    {
        $admin = User::factory()->create();
        $employee = Employee::create([
            'code' => 'HBG005',
            'name' => 'Ngô Thị E',
            'active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'name' => 'Ngô Thị E Updated',
            'facebook' => 'https://facebook.com/ngothie',
            'whatsapp' => '+84988776655',
            'linkedin' => 'https://linkedin.com/in/ngothie',
            'active' => '1',
        ]);

        $response->assertRedirect();
        $employee->refresh();
        $this->assertEquals('Ngô Thị E Updated', $employee->name);
        $this->assertEquals('https://facebook.com/ngothie', $employee->facebook);
        $this->assertEquals('+84988776655', $employee->whatsapp);
        $this->assertEquals('https://linkedin.com/in/ngothie', $employee->linkedin);
    }

    public function test_public_card_renders_viber_and_profile_qr_and_official_facebook(): void
    {
        $employee = Employee::create([
            'code' => 'HBG006',
            'name' => 'Hoàng Viber',
            'phone' => '0901234567',
            'viber' => '0901234567',
            'active' => true,
        ]);

        $response = $this->get('/HBG006');
        $response->assertStatus(200);
        $response->assertSee('viber://chat?number=%2B84901234567', false);
        $response->assertSee('https://www.facebook.com/hoabinhgroupofficial/', false);
        $response->assertSee('https://profile.hoabinh-group.com/', false);
        $response->assertSee('Hồ sơ năng lực tập đoàn');
        $response->assertSee('Thông tin thêm');
    }

    public function test_vcard_download_includes_viber(): void
    {
        Employee::create([
            'code' => 'HBG007',
            'name' => 'Trịnh Viber',
            'viber' => '0988776655',
            'active' => true,
        ]);

        $response = $this->get('/HBG007?download=vcard');
        $response->assertStatus(200);
        $this->assertStringContainsString('X-SOCIALPROFILE;TYPE=viber:viber://chat?number=%2B84988776655', $response->getContent());
        $this->assertStringContainsString('ORG:HoaBinh Group', $response->getContent());
    }

    public function test_admin_can_delete_employee(): void
    {
        $admin = User::factory()->create();
        $employee = Employee::create([
            'code' => 'HBG008',
            'name' => 'Người Cần Xóa',
            'active' => true,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.employees.destroy', $employee));

        $response->assertRedirect(route('admin.employees.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('employees', ['code' => 'HBG008']);
    }

    public function test_admin_can_bulk_delete_employees(): void
    {
        $admin = User::factory()->create();
        $emp1 = Employee::create(['code' => 'HBG009', 'name' => 'Người 1', 'active' => true]);
        $emp2 = Employee::create(['code' => 'HBG010', 'name' => 'Người 2', 'active' => true]);
        $emp3 = Employee::create(['code' => 'HBG011', 'name' => 'Người 3', 'active' => true]);

        $response = $this->actingAs($admin)->delete(route('admin.employees.bulk_destroy'), [
            'ids' => [$emp1->id, $emp2->id],
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('employees', ['id' => $emp1->id]);
        $this->assertDatabaseMissing('employees', ['id' => $emp2->id]);
        $this->assertDatabaseHas('employees', ['id' => $emp3->id]);
    }

    public function test_guest_cannot_delete_employee(): void
    {
        $employee = Employee::create([
            'code' => 'HBG012',
            'name' => 'Khách Không Được Xóa',
            'active' => true,
        ]);

        $response = $this->delete(route('admin.employees.destroy', $employee));
        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }
}
