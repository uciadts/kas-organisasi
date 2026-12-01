CREATE TABLE pemasukan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  keterangan VARCHAR(100) NOT NULL,
  nominal INT NOT NULL,
  bukti VARCHAR(40) NULL,
  bukti_nama VARCHAR(100) NULL,
  dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO pemasukan (keterangan, nominal) VALUES
  ('Iuran awal anggota', 500000);
