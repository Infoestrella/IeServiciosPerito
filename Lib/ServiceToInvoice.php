<?php

namespace FacturaScripts\Plugins\IeServiciosPerito\Lib;

use FacturaScripts\Core\Base\Calculator;
use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Base\ExtensionsTrait;
use FacturaScripts\Core\Model\Base\SalesDocument;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\FacturaCliente;
use FacturaScripts\Plugins\Servicios\Model\ServicioAT;

class ServiceToInvoice
{
    use ExtensionsTrait;

    public static function invoice(ServicioAT &$service): bool
    {
        $customer = new Cliente();
        if (false === $customer->loadFromCode($service->codcliente)) {
            return false;
        }

        $database = new DataBase();
        $database->beginTransaction();

        $newInvoice = new FacturaCliente();
        $newInvoice->setSubject($customer);
        $newInvoice->codagente = $service->codagente ?? $newInvoice->codagente;
        $newInvoice->codalmacen = $service->codalmacen;
        $newInvoice->idempresa = $service->idempresa;
        $newInvoice->idservicio = $service->idservicio;
        $newInvoice->nick = $service->nick;

        if (property_exists($service, 'idproyecto') &&
            property_exists($newInvoice, 'idproyecto') &&
            $service->idproyecto) {
            $newInvoice->idproyecto = $service->idproyecto;
        }

        $pipe = new self();
        $pipeInvoice = $pipe->pipe('invoice', $service, $newInvoice);
        if ($pipeInvoice) {
            $newInvoice = $pipeInvoice;
        }

        if (false === $newInvoice->save()) {
            $database->rollback();
            return false;
        }

        if (false === static::addLineService($newInvoice, $service)) {
            $database->rollback();
            return false;
        }

        $service->idestado = 3;
        if (empty($service->closedate)) {
            $service->closedate = date('Y-m-d');
        }
        $service->save();
        Tools::log()->notice("Servicio completado y facturado");

        return static::recalculate($newInvoice, $database);
    }

    protected static function addLineService(SalesDocument &$doc, ServicioAT $service): bool
    {
        $saveLine = false;

        $newLine = $doc->getNewLine();
        $newLine->referencia = '1';
        $newLine->cantidad = 0;
        $newLine->descripcion = Tools::lang()->trans('service') . ': ' . $service->codigo
            . ", Referencia: " . $service->reference
            . " (" . $service->fecha . ')';
        $newLine->pvpunitario = $service->neto;
        $saveLine = true;

        $pipe = new self();
        $pipeLine = $pipe->pipe('lineService', $service, $newLine);
        if ($pipeLine) {
            $newLine = $pipeLine;
        }

        if ($saveLine && false === $newLine->save()) {
            return false;
        }

        return true;
    }

    protected static function recalculate(SalesDocument &$newDoc, DataBase &$database): bool
    {
        $lines = $newDoc->getLines();
        Calculator::calculate($newDoc, $lines, true);
        if (Calculator::calculate($newDoc, $lines, true)) {
            $database->commit();
            return true;
        }

        $database->rollback();
        return false;
    }
}
