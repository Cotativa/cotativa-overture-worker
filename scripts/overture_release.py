#!/usr/bin/env python3
"""Resolve the active Overture data release from the official STAC catalog.

The Cotativa private panel may still dispatch a historical release. Always
prefer STAC.latest to prevent searches against expired data snapshots.
"""
import json
import re
import sys
import urllib.error
import urllib.request

STAC_CATALOG = "https://stac.overturemaps.org/catalog.json"
RELEASE_RE = re.compile(r"20[0-9]{2}-[0-9]{2}-[0-9]{2}\.[0-9]+")


def fetch_latest_release() -> str:
    request = urllib.request.Request(
        STAC_CATALOG,
        headers={
            "Accept": "application/json",
            "User-Agent": "Cotativa-Overture-Worker/1.1",
        },
    )
    try:
        with urllib.request.urlopen(request, timeout=12) as response:
            catalog = json.load(response)
    except (OSError, ValueError, json.JSONDecodeError) as exc:
        raise RuntimeError(
            "Overture STAC indisponivel: nao foi possivel consultar a versao "
            "atual. Pesquisa cancelada sem usar uma versao expirada."
        ) from exc

    if not isinstance(catalog, dict):
        raise RuntimeError("Catalogo Overture STAC retornou estrutura invalida")
    latest = catalog.get("latest")
    if not isinstance(latest, str):
        raise RuntimeError("Catalogo Overture STAC nao informou a versao latest")
    release = latest.strip().rstrip("/")
    if not RELEASE_RE.fullmatch(release):
        raise RuntimeError("Catalogo Overture STAC retornou uma versao invalida")
    return release


def resolve_release(requested: str = "latest") -> str:
    """Use the live STAC version, even when older dispatchers send a fixed ID."""
    latest = fetch_latest_release()
    if (requested or "latest") not in ("latest", latest):
        print(
            f"[Overture] Release solicitado {requested!r} substituido "
            f"automaticamente pelo latest {latest!r}.",
            file=sys.stderr,
        )
    print(f"[Overture] Release ativo: {latest}", file=sys.stderr)
    return latest
