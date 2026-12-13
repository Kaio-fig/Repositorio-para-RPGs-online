"""Move an issue in the Arca do Aventureiro GitHub Project."""

from __future__ import annotations

import argparse
import json
import subprocess
import sys
from collections.abc import Callable, Sequence


OWNER = "Kaio-fig"
REPOSITORY = "Repositorio-para-RPGs-online"
PROJECT_NUMBER = "2"
STATUSES = (
    "Backlog",
    "Pronta para fazer",
    "Fazendo",
    "Revisão",
    "Pronta para merge",
    "Feita",
)


def move_card(
    issue_number: int,
    status: str,
    run: Callable[..., subprocess.CompletedProcess[str]] = subprocess.run,
) -> None:
    """Look up an issue URL and set its Status in project #2."""
    issue_result = run(
        [
            "gh",
            "issue",
            "view",
            str(issue_number),
            "--repo",
            f"{OWNER}/{REPOSITORY}",
            "--json",
            "url",
        ],
        capture_output=True,
        text=True,
        check=False,
    )
    if issue_result.returncode:
        message = issue_result.stderr.strip() or "não foi possível localizar a issue."
        raise RuntimeError(message)

    try:
        issue_url = json.loads(issue_result.stdout)["url"]
    except (json.JSONDecodeError, KeyError, TypeError) as error:
        raise RuntimeError("resposta inesperada do gh ao consultar a issue.") from error

    move_result = run(
        [
            "gh",
            "project",
            "item-edit",
            PROJECT_NUMBER,
            "--owner",
            OWNER,
            "--url",
            issue_url,
            "--field",
            "Status",
            "--value",
            status,
        ],
        capture_output=True,
        text=True,
        check=False,
    )
    if move_result.returncode:
        message = move_result.stderr.strip() or "não foi possível atualizar o card."
        raise RuntimeError(message)


def parse_args(argv: Sequence[str] | None = None) -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Move uma issue no quadro Esteira - Arca do Aventureiro."
    )
    parser.add_argument("numero", type=int, help="número da issue no GitHub")
    parser.add_argument("status", choices=STATUSES, help="coluna de destino")
    args = parser.parse_args(argv)
    if args.numero < 1:
        parser.error("numero deve ser um inteiro positivo")
    return args


def main(argv: Sequence[str] | None = None) -> int:
    args = parse_args(argv)
    try:
        move_card(args.numero, args.status)
    except (RuntimeError, FileNotFoundError) as error:
        print(f"Erro: {error}", file=sys.stderr)
        return 1
    print(f"Issue #{args.numero} movida para {args.status}.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
