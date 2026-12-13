import json
import unittest
from contextlib import redirect_stderr
from io import StringIO
from unittest.mock import Mock

from scripts.mover_card import STATUSES, move_card, parse_args


class MoveCardTests(unittest.TestCase):
    def test_moves_issue_using_its_url_and_named_status(self):
        run = Mock(
            side_effect=[
                Mock(returncode=0, stdout=json.dumps({"url": "https://github.com/Kaio-fig/Repositorio-para-RPGs-online/issues/7"}), stderr=""),
                Mock(returncode=0, stdout="", stderr=""),
            ]
        )

        move_card(7, "Revisão", run=run)

        self.assertEqual(run.call_count, 2)
        self.assertEqual(run.call_args_list[1].args[0][-2:], ["--value", "Revisão"])
        self.assertIn("https://github.com/Kaio-fig/Repositorio-para-RPGs-online/issues/7", run.call_args_list[1].args[0])

    def test_rejects_unknown_status(self):
        error = StringIO()
        with redirect_stderr(error), self.assertRaises(SystemExit) as raised:
            parse_args(["7", "Em andamento"])

        self.assertEqual(raised.exception.code, 2)
        self.assertIn("invalid choice", error.getvalue())

    def test_statuses_match_the_board_columns(self):
        self.assertEqual(
            STATUSES,
            ("Backlog", "Pronta para fazer", "Fazendo", "Revisão", "Pronta para merge", "Feita"),
        )


if __name__ == "__main__":
    unittest.main()
