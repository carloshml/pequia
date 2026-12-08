<?php
require_once __DIR__ . '/../config/auth.php';

finalizarSessao();

irPara(urlProjeto('index.php'));
