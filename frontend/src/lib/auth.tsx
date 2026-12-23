"use client";

import { createContext, useCallback, useContext, useEffect, useState } from "react";
import { api, ApiError } from "./api";
import type { User } from "./types";

type Auth = {
  user: User | null;
  loading: boolean;
  error: string;
  setUser: (user: User | null) => void;
  logout: () => Promise<void>;
};

const AuthContext = createContext<Auth | null>(null);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    api<{ user: User }>("me")
      .then((data) => setUser(data.user))
      .catch((e: ApiError) => {
        if (e.status !== 401) setError(e.message);
      })
      .finally(() => setLoading(false));

    const signedOut = () => setUser(null);
    window.addEventListener("tavhs:signed-out", signedOut);
    return () => window.removeEventListener("tavhs:signed-out", signedOut);
  }, []);

  const logout = useCallback(async () => {
    await api("logout", { method: "POST" }).catch(() => {});
    // A full reload drops every piece of the previous user's data.
    window.location.assign("/login");
  }, []);

  return (
    <AuthContext.Provider value={{ user, loading, error, setUser, logout }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const auth = useContext(AuthContext);
  if (!auth) throw new Error("useAuth must be used inside AuthProvider");
  return auth;
}

/** For pages inside the app shell, where a user is always signed in. */
export function useUser() {
  return useAuth().user!;
}
