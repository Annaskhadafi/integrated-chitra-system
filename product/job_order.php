<?php
// Urutan tahapan repair. Ejaan harus sama dengan isi kolom job.job di database.
const JOB_STEPS = "'Skiving','Buffing','Dimensi Luka','Cementing','Buffing InnerLinner','Install Patch','Built Up','Curing','Finishing','Painting'";

// Bagian pertama menaruh job yang tidak terdaftar di paling bawah.
const JOB_ORDER_SQL = "FIELD(TRIM(job), " . JOB_STEPS . ") = 0, FIELD(TRIM(job), " . JOB_STEPS . ")";
