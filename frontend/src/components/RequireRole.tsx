"use client";

import { Lock } from "lucide-react";
import { useUser } from "@/lib/auth";
import type { Role } from "@/lib/types";
import { Card, EmptyState } from "./ui";

/** Only tidies the screen. The Laravel API is what enforces the rules. */
export function RequireRole({ roles, children }: { roles: Role[]; children: React.ReactNode }) {
  if (!roles.includes(useUser().role)) {
    return (
      <Card>
        <EmptyState title="This page is not available for your account" icon={Lock} />
      </Card>
    );
  }
  return children;
}
