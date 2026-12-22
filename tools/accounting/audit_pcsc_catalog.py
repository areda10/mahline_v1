#!/usr/bin/env python3
"""Audit structurel non certifiant des transcriptions candidates PCSC.

Ce contrôle ne valide ni la fidélité au scan, ni la conformité réglementaire.
Il préserve les occurrences en doublon et ne corrige jamais un code/libellé.
"""
from __future__ import annotations

import argparse
import csv
import re
import sys
from collections import Counter
from pathlib import Path

EXPECTED_COLUMNS = [
    "code", "label_fr", "parent_code", "hierarchy_level", "account_kind",
    "model", "source_printed_page", "source_url", "source_type",
    "validation_status", "notes",
]
KINDS_BY_LEVEL = {
    1: {"class"},
    2: {"rubrique", "group"},
    3: {"poste", "group"},
    4: {"compte_principal", "account"},
    5: {"compte_divisionnaire", "compte divisionnaire", "compte_detail"},
}
CANONICAL_FILES = [
    "pcsc_class_1_normal_title_v.csv",
    *[f"pcsc_candidate_class_{n}.csv" for n in range(2, 9)],
    *[f"pcsc_class_{n}_simplified_title_iv.csv" for n in range(1, 9)],
]
SUPERSEDED_FILES = {"pcsc_candidate_class_1.csv"}


def audit_file(path: Path) -> tuple[list[str], list[str], dict[str, object]]:
    errors: list[str] = []
    warnings: list[str] = []
    stats: dict[str, object] = {"file": str(path), "rows": 0}
    try:
        handle = path.open("r", encoding="utf-8-sig", newline="")
    except OSError as exc:
        return [f"{path}: impossible à lire: {exc}"], warnings, stats

    with handle:
        reader = csv.DictReader(handle)
        if reader.fieldnames != EXPECTED_COLUMNS:
            errors.append(
                f"{path}: en-tête différent du schéma attendu "
                f"(attendu {len(EXPECTED_COLUMNS)} colonnes)."
            )
            return errors, warnings, stats

        codes: Counter[str] = Counter()
        parents: set[str] = set()
        rows: list[dict[str, str]] = []
        for line_number, row in enumerate(reader, start=2):
            if not row or all(value is None or value == "" for value in row.values()):
                continue
            if None in row:
                errors.append(f"{path}:{line_number}: colonnes supplémentaires détectées.")
                continue
            missing = [name for name in EXPECTED_COLUMNS if row.get(name) is None]
            if missing:
                errors.append(f"{path}:{line_number}: colonnes manquantes: {', '.join(missing)}.")
                continue
            code = (row.get("code") or "").strip()
            if not code:
                errors.append(f"{path}:{line_number}: code vide.")
                continue
            rows.append(row)
            codes[code] += 1
            parents.add(code)
            expected_model = "simplified" if "_simplified_" in path.name else "normal"
            actual_model = (row.get("model") or "").strip()
            if actual_model != expected_model:
                errors.append(
                    f"{path}:{line_number}: modèle {actual_model!r}; "
                    f"attendu {expected_model!r} d'après le fichier."
                )

            level_text = (row.get("hierarchy_level") or "").strip()
            try:
                level = int(level_text)
            except ValueError:
                errors.append(f"{path}:{line_number}: hierarchy_level non entier: {level_text!r}.")
                continue
            allowed_kinds = KINDS_BY_LEVEL.get(level)
            kind = (row.get("account_kind") or "").strip()
            if allowed_kinds is None or kind not in allowed_kinds:
                errors.append(
                    f"{path}:{line_number}: niveau {level} incompatible avec "
                    f"account_kind={kind!r}; valeurs admises={sorted(allowed_kinds or set())}."
                )
            page = (row.get("source_printed_page") or "").strip()
            if not page.isdigit():
                errors.append(f"{path}:{line_number}: page source non numérique: {page!r}.")
            if not (row.get("source_url") or "").strip():
                warnings.append(f"{path}:{line_number}: source_url vide.")
            elif "://" not in row["source_url"]:
                warnings.append(
                    f"{path}:{line_number}: source_url n'est pas une URL; provenance à clarifier."
                )
            if not (row.get("label_fr") or "").strip():
                warnings.append(
                    f"{path}:{line_number}: libellé source vide; ne pas inventer de libellé."
                )

        stats["rows"] = len(rows)
        stats["models"] = sorted({(r.get("model") or "").strip() for r in rows})
        stats["duplicate_codes"] = {
            code: count for code, count in sorted(codes.items()) if count > 1
        }
        stats["validation_statuses"] = sorted(
            {(r.get("validation_status") or "").strip() for r in rows}
        )

        for line_number, row in enumerate(rows, start=2):
            parent = (row.get("parent_code") or "").strip()
            if parent and parent not in parents:
                warnings.append(
                    f"{path}:{line_number}: parent {parent!r} absent du même fichier; "
                    "vérifier parent virtuel/regroupement ou transcription."
                )

        if stats["duplicate_codes"]:
            warnings.append(
                f"{path}: codes répétés conservés comme occurrences source; "
                "revue manuelle requise, aucune déduplication automatique."
            )
    return errors, warnings, stats


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        "--data-dir",
        type=Path,
        default=Path("docs/domains/accounting/data"),
        help="Répertoire des CSV PCSC (défaut: docs/domains/accounting/data).",
    )
    parser.add_argument(
        "--all-csv",
        action="store_true",
        help="Auditer tous les CSV du répertoire, y compris les fichiers historiques.",
    )
    args = parser.parse_args()

    if not args.data_dir.is_dir():
        print(f"ERREUR: répertoire introuvable: {args.data_dir}", file=sys.stderr)
        return 2

    names = (
        sorted(
            p.name for p in args.data_dir.glob("*.csv")
            if re.fullmatch(r"pcsc_candidate_class_[1-8]\.csv", p.name)
            or re.fullmatch(r"pcsc_class_[1-8]_(?:simplified_title_iv|normal_title_v)\.csv", p.name)
        )
        if args.all_csv else CANONICAL_FILES
    )
    names = [name for name in names if name not in SUPERSEDED_FILES]
    errors: list[str] = []
    warnings: list[str] = []
    print("AUDIT STRUCTUREL PCSC — NON CERTIFIANT")
    print("Aucune correction, fusion, renumérotation ou déduplication n'est effectuée.\n")

    for name in names:
        path = args.data_dir / name
        if not path.is_file():
            errors.append(f"{path}: fichier canonique attendu absent.")
            continue
        file_errors, file_warnings, stats = audit_file(path)
        errors.extend(file_errors)
        warnings.extend(file_warnings)
        print(
            f"- {name}: {stats.get('rows', 0)} lignes; "
            f"modèles={stats.get('models', [])}; "
            f"doublons={stats.get('duplicate_codes', {})}"
        )

    print(f"\nErreurs structurelles: {len(errors)}")
    for item in errors:
        print(f"ERREUR: {item}")
    print(f"Avertissements à arbitrer: {len(warnings)}")
    for item in warnings:
        print(f"AVERTISSEMENT: {item}")
    print("\nVERDICT: NON CERTIFIÉ — contrôle structurel uniquement.")
    return 1 if errors else 0


if __name__ == "__main__":
    raise SystemExit(main())
