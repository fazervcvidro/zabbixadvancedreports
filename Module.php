<?php declare(strict_types = 1);

namespace AdvancedReports;

use Zabbix\Core\CModule;
use CController;  // Adicionar esta linha

class Module extends CModule {

    public function init(): void {
        // Usar string completa ao invés de ::class
        $this->addAction('advanced_reports', [
            'class' => 'AdvancedReports\\Actions\\AdvancedReportsView'
        ]);

        $this->addAction('advanced_reports.create', [
            'class' => 'AdvancedReports\\Actions\\AdvancedReportsCreate'
        ]);

        $this->addAction('advanced_reports.download', [
            'class' => 'AdvancedReports\\Actions\\AdvancedReportsDownload'
        ]);
    }

    // Corrigir assinatura
    public function onBeforeAction(CController $action = null): void {
        // Compatível com Zabbix 6.4 e 7.0
        return;
    }

    // Adicionar este método opcional
    public function onAfterAction(CController $action = null): void {
        return;
    }

    public function onTerminate(): void {
        return;
    }
}