<?= $this->extend('layouts/gsu_admin/main_layout') ?>
<?= $this->section('page_title') ?>Overview<?= $this->endSection() ?>
<?= $this->section('content') ?><?= $this->renderSection('dashboard_content') ?><?= $this->endSection() ?>
