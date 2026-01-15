<?= $this->extend('layouts/gsu_admin/main_layout') ?>

<?= $this->section('page_title') ?>Dashboard<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= $this->renderSection('dashboard_content') ?>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<?= $this->renderSection('page_scripts') ?>
<?= $this->endSection() ?>