<?php

namespace FacturaScripts\Plugins\IeServiciosPerito;

use FacturaScripts\Core\Template\InitClass;
use FacturaScripts\Core\Lib\AjaxForms\SalesHeaderHTML;

final class Init extends InitClass
{
    public function init(): void
    {
        $this->loadExtension(new Extension\Controller\EditServicioAT());
    }

    public function update(): void
    {
    }

    public function uninstall(): void
    {
    }
}