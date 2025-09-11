<?php

namespace FacturaScripts\Plugins\IeServiciosPerito\Extension\Controller;

use Closure;

class EditServicioAT
{
    public function createViews(): Closure
    {
        return function(){
            $this->addButton('EditServicioAT', [
                'action' => 'make-invoice',
                'color' => 'warning',
                'confirm' => true,
                'icon' => 'fa-solid fa-magic',
                'label' => 'make-invoice'
            ]);
                            
            unset($this->views['EditServicioCategoriaAT']);
            unset($this->views['EditTrabajoAT']);
            unset($this->views['EditServicioCheckAT']);
            unset($this->views['EditCrmNota']);
            unset($this->views['ListAlbaranCliente']);
            unset($this->views['ListPresupuestoCliente']);
        };
    }
}