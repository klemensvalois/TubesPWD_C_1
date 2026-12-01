ALTER TABLE lms_admin.admin ADD COLUMN foto VARCHAR(255) DEFAULT NULL;
ALTER TABLE lms_dosen.dosen ADD COLUMN foto VARCHAR(255) DEFAULT NULL;
ALTER TABLE lms_mahasiswa.mahasiswa ADD COLUMN foto VARCHAR(255) DEFAULT NULL;

ALTER TABLE lms_admin.kelas
ADD COLUMN fakultas_id INT DEFAULT NULL AFTER dosen_id,
ADD COLUMN prodi_id INT DEFAULT NULL AFTER fakultas_id,
ADD COLUMN jml_week INT NOT NULL DEFAULT 14;

ALTER TABLE lms_admin.kelas
ADD FOREIGN KEY (fakultas_id) REFERENCES lms_admin.fakultas(id) ON UPDATE CASCADE ON DELETE SET NULL,
ADD FOREIGN KEY (prodi_id) REFERENCES lms_admin.prodi(id) ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE lms_dosen.materi ADD COLUMN week INT NOT NULL DEFAULT 1 AFTER kelas_id;
ALTER TABLE lms_dosen.tugas ADD COLUMN week INT NOT NULL DEFAULT 1 AFTER kelas_id;

update data base kalian jika kalian udah ada database ini guys. 



CREATE TABLE IF NOT EXISTS lms_admin.laporan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelapor_role VARCHAR(10) NOT NULL,
    pelapor_id INT NOT NULL,
    nama VARCHAR(100),
    nomor_id VARCHAR(30),
    email VARCHAR(100),
    kategori VARCHAR(20) NOT NULL,
    perangkat VARCHAR(30),
    pesan TEXT NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'baru',
    tanggapan TEXT,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

update data base kalian jika kalian udah ada database ini guys.