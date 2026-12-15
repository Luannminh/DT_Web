<?php

namespace App\Console\Commands;

use App\Models\Administrator;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdministrator extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Tạo tài khoản ADMIN bằng dữ liệu nhập trực tiếp trong terminal';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Lệnh này cần chạy trong terminal tương tác.');

            return self::FAILURE;
        }

        $username = trim((string) $this->ask('Tên đăng nhập'));
        $name = trim((string) $this->ask('Họ tên'));
        $account = Validator::make(
            ['username' => $username, 'name' => $name],
            ['username' => 'required|alpha_dash:ascii|max:255|unique:quan_tri_vien,ten_dang_nhap', 'name' => 'required|string|max:255']
        );

        if ($account->fails()) {
            $this->error($account->errors()->first());

            return self::FAILURE;
        }

        $password = (string) $this->secret('Mật khẩu (ít nhất 12 ký tự)', false);
        $confirmation = (string) $this->secret('Nhập lại mật khẩu', false);
        $passwordRules = Validator::make(['password' => $password], [
            'password' => ['required', Password::min(12)],
        ]);

        if ($passwordRules->fails() || strlen($password) > 72 || ! hash_equals($password, $confirmation)) {
            $this->error('Hai mật khẩu phải trùng nhau, có ít nhất 12 ký tự và tối đa 72 byte.');

            return self::FAILURE;
        }

        try {
            Administrator::create([
                'ten_dang_nhap' => $username,
                'ho_ten' => $name,
                'mat_khau_bam' => Hash::make($password),
                'vai_tro' => Administrator::ROLE,
                'dang_hoat_dong' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->error('Tên đăng nhập đã tồn tại.');

            return self::FAILURE;
        }

        $this->info('Đã tạo tài khoản ADMIN.');

        return self::SUCCESS;
    }
}
