<?php
// Routes the Quick Install code (Symfony Process) to the demo backend

namespace Symfony\Component\Process;

class Process {
	private int $exitCode = 0;
	private string $output = "";

	public function __construct(private array $command) {}

	public function setTimeout(?float $timeout): static {
		return $this;
	}
	public function run(): int {
		[$this->exitCode, $lines] = \LocalPanel\run($this->getCommandLine());
		$this->output = implode("\n", $lines);
		return $this->exitCode;
	}
	public function isSuccessful(): bool {
		return $this->exitCode === 0;
	}
	public function getExitCode(): int {
		return $this->exitCode;
	}
	public function getExitCodeText(): string {
		return "";
	}
	public function getOutput(): string {
		return $this->output;
	}
	public function getErrorOutput(): string {
		return "";
	}
	public function isOutputDisabled(): bool {
		return false;
	}
	public function getWorkingDirectory(): ?string {
		return null;
	}
	public function getCommandLine(): string {
		return implode(" ", array_map("escapeshellarg", $this->command));
	}
}
