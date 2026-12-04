<?php

namespace Database\Factories;

use App\Models\UnitKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

class PegawaiFactory extends Factory
{
    public function definition(): array
    {
        $isDosen = $this->faker->boolean(55);
        $golongan = $this->faker->randomElement(['III/a', 'III/b', 'III/c', 'III/d', 'IV/a']);

        return [
            'nip' => $this->faker->unique()->numerify('199#######202###0##'),
            'nidn' => $isDosen ? $this->faker->unique()->numerify('06########') : null,
            'nama_lengkap' => $this->faker->name(),
            'gelar_depan' => $isDosen && $this->faker->boolean(30) ? 'Dr.' : null,
            'gelar_belakang' => $isDosen ? $this->faker->randomElement(['S.Kom., M.Kom.', 'S.E., M.M.', 'S.Psi., M.Psi.', 'S.T., M.T.']) : $this->faker->randomElement(['S.Sos.', 'S.Kom.', 'A.Md.', 'S.E.']),
            'jenis_kelamin' => $this->faker->randomElement(['L', 'P']),
            'tempat_lahir' => $this->faker->randomElement(['Semarang', 'Yogyakarta', 'Solo', 'Magelang', 'Salatiga', 'Kudus']),
            'tanggal_lahir' => $this->faker->date('Y-m-d', '1995-01-01'),
            'alamat' => 'Semarang, Jawa Tengah',
            'no_hp' => '08' . $this->faker->numerify('##########'),
            'email_institusi' => $this->faker->unique()->safeEmail(),
            'tipe_pegawai' => $isDosen ? 'dosen' : 'tendik',
            'status_kepegawaian' => $this->faker->randomElement(['tetap', 'tetap', 'kontrak']),
            'unit_kerja_id' => UnitKerja::inRandomOrder()->value('id') ?? 1,
            'golongan' => $golongan,
            'pangkat' => 'Penata Muda',
            'no_rekening' => $this->faker->numerify('13500#######'),
            'nama_bank' => $this->faker->randomElement(['Bank Mandiri', 'BCA', 'BRI', 'BNI']),
            'tanggal_masuk' => $this->faker->dateTimeBetween('-10 years', '-6 months')->format('Y-m-d'),
            'is_aktif' => true,
        ];
    }
}
