@echo off
color 0A
echo ===================================================
echo     OGRENCI TAKIP SISTEMI - TELEFON BAGLANTISI
echo ===================================================
echo.
echo Telefonla baglanmak icin Windows Guvenlik Duvarinda 
echo Apache sunucusuna (Port 80) gerekli izin veriliyor...
echo.
netsh advfirewall firewall add rule name="XAMPP Apache Ogr Takip" dir=in action=allow protocol=TCP localport=80
echo.
echo Islem basariyla tamamlandi! 
echo.
echo Lutfen telefonunuzun tarayicisini (Chrome, Safari vb.) acin
echo ve sayfayi yenileyin. Artiq baglanabileceksiniz.
echo.
pause
