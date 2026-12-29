<?php

namespace GDE\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * O Kubernetes so sabe que um cron falhou pelo status de saida, e die('texto')
 * sai com 0. Roda scripts de verdade em outro processo.
 */
class CronTest extends TestCase {

	private function rodar($codigo) {
		$arquivo = tempnam(sys_get_temp_dir(), 'gde_cron');
		file_put_contents($arquivo, "<?php\nrequire ".var_export(realpath(__DIR__.'/../../classes/GDE/Cron.php'), true).";\n".
			"GDE\\Cron::Vigiar(function() { echo 'AVISOU'; });\n".$codigo);
		exec(escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg($arquivo).' 2>&1', $saida, $status);
		unlink($arquivo);
		return array($status, implode("\n", $saida));
	}

	public function testQuemTerminaSaiComZero() {
		list($status, $saida) = $this->rodar('GDE\\Cron::Fim();');
		$this->assertSame(0, $status);
		$this->assertStringNotContainsString('AVISOU', $saida);
		// cron/dac_catalogo.php confere a ultima linha
		$this->assertSame('FIM!', substr(rtrim($saida), -4));
	}

	public static function falhas() {
		return array(
			'die com texto' => array('die("ERRO: Transacao falhou!");'),
			'excecao tratada' => array('set_exception_handler(function() { die("log"); }); throw new Exception("x");'),
			'erro fatal' => array('funcao_que_nao_existe();'),
			'acabou sem passar pelo fim' => array('echo "ok";'),
		);
	}

	#[DataProvider('falhas')]
	public function testQuemNaoTerminaSaiComUmEAvisa($codigo) {
		list($status, $saida) = $this->rodar($codigo);
		$this->assertSame(1, $status);
		$this->assertStringContainsString('AVISOU', $saida);
	}
}
