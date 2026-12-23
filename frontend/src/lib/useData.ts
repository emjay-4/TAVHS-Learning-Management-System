"use client";

import { useCallback, useEffect, useState } from "react";
import { api, ApiError } from "./api";

/** GET a path. Keeps the previous data while a new filter loads. */
export function useData<T>(path: string | null) {
  const [version, setVersion] = useState(0);
  const [state, setState] = useState<{ key: string; data?: T; error?: string }>({ key: "" });
  const key = path === null ? "" : `${path}#${version}`;

  useEffect(() => {
    if (path === null) return;
    let live = true;
    api<T>(path)
      .then((data) => live && setState({ key, data }))
      .catch((e: ApiError) => live && setState({ key, error: e.message }));
    return () => {
      live = false;
    };
  }, [path, key]);

  const reload = useCallback(() => setVersion((v) => v + 1), []);

  return {
    data: state.data,
    error: state.key === key ? state.error : undefined,
    loading: state.key !== key,
    reload,
  };
}
