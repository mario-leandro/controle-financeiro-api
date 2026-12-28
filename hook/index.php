<?php

use Src\Core\Helper;

class Hook {
    private Helper $helper;

    public function __construct(
        Helper $helper
    ) {
        $this->helper = $helper;
    }

    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            echo 'Método não permitido';
            http_response_code(405);
            exit;
        }

        $dados = $this->helper->Request();

        $this->helper->LogMsg('Dados recebidos no webhook: ' . json_encode($dados), 'hook');
        $this->processarDadosHook($dados);
    }

    private function processarDadosHook(array $dados): void
    {
        // Aqui você pode adicionar a lógica para processar os dados recebidos
        $this->helper->LogMsg('Processando dados do webhook: ' . json_encode($dados), 'hook');

        

        $this->helper->LogMsg('Dados do webhook processados com sucesso.', 'hook');
    }
}
