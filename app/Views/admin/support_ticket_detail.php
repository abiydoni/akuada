<?= $this->extend('layouts/admin') ?>
<?= $this->section('admin_content') ?>
<?= view('shared/help_center_detail', get_defined_vars()) ?>
<?= $this->endSection() ?>
