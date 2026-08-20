<?php
namespace Database\Seeders;
use App\Models\{Product, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        User::updateOrCreate(['email'=>'admin@sabrinafreshfruit.test'],['name'=>'Admin Sabrina','password'=>Hash::make('admin12345'),'role'=>'admin']);
        foreach ([
            ['Apel Fuji','Umum',35000,30],['Jeruk Medan','Lokal',28000,40],['Pisang Cavendish','Umum',22000,50],['Mangga Harum Manis','Lokal',30000,25],['Semangka Merah','Lokal',18000,20],['Melon Golden','Umum',32000,18],['Pepaya California','Lokal',16000,35],['Nanas Madu','Lokal',20000,30],['Anggur Merah','Umum',65000,20],['Pir Singo','Umum',42000,24],['Salak Pondoh','Lokal',25000,30],['Jambu Kristal','Lokal',24000,28],['Rambutan Binjai','Lokal',26000,22],['Duku Palembang','Lokal',38000,20],['Durian Montong','Lokal',85000,15],['Sirsak','Lokal',23000,18],['Alpukat Mentega','Lokal',36000,25],['Kiwi Hijau','Umum',55000,20],['Stroberi Bandung','Lokal',45000,20],['Lemon Impor','Umum',40000,25],
        ] as [$name,$category,$price,$stock]) Product::updateOrCreate(['name'=>$name],compact('category','price','stock')+['description'=>'Buah segar pilihan Sabrina Fresh Fruit.','is_active'=>true]);
    }
}
