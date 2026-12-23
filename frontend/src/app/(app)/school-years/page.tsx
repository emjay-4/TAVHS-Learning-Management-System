"use client";

import { CalendarPlus } from "lucide-react";
import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, Button, Card, Modal, PageHeader, Spinner } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { useData } from "@/lib/useData";

type Year = { school_year_id: number; name: string; is_active: boolean };

export default function SchoolYearsPage() {
  return (
    <RequireRole roles={["PRINCIPAL"]}>
      <SchoolYears />
    </RequireRole>
  );
}

function SchoolYears() {
  const { data, error, reload } = useData<{ school_years: Year[]; next_name: string }>("school-years");
  const [pending, setPending] = useState<Year | "new" | null>(null);
  const [busy, setBusy] = useState(false);
  const [failed, setFailed] = useState("");

  async function confirm() {
    setBusy(true);
    setFailed("");
    try {
      if (pending === "new") await api("school-years", { method: "POST" });
      else await api(`school-years/${pending!.school_year_id}/activate`, { method: "PATCH" });
      reload();
    } catch (e) {
      setFailed((e as ApiError).message);
    } finally {
      setBusy(false);
      setPending(null);
    }
  }

  const name = pending === "new" ? data?.next_name : pending?.name;

  return (
    <div className="mx-auto max-w-2xl">
      <PageHeader
        title="School Year"
        subtitle="New lessons and sections go to the current year."
        actions={
          data && (
            <Button onClick={() => setPending("new")}>
              <CalendarPlus className="size-4" /> Start SY {data.next_name}
            </Button>
          )
        }
      />
      {(error || failed) && (
        <div className="mb-4">
          <Alert>{error || failed}</Alert>
        </div>
      )}
      {!data ? (
        !error && <Spinner />
      ) : (
        <Card>
          <ul className="divide-y divide-slate-100">
            {data.school_years.map((y) => (
              <li key={y.school_year_id} className="flex items-center justify-between px-5 py-4">
                <span className="font-medium">SY {y.name}</span>
                {y.is_active ? (
                  <Badge tone="green">Current</Badge>
                ) : (
                  <Button variant="secondary" className="h-8" onClick={() => setPending(y)}>
                    Make current
                  </Button>
                )}
              </li>
            ))}
          </ul>
        </Card>
      )}

      {pending && (
        <Modal title={`Make SY ${name} current?`} onClose={() => setPending(null)}>
          <p className="text-sm text-slate-600">
            This changes the whole school. Students see only SY {name} lessons and are asked for their section, and
            teachers see only their SY {name} classes. Older lessons are kept for staff.
          </p>
          <div className="mt-5 flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setPending(null)}>
              Cancel
            </Button>
            <Button loading={busy} onClick={confirm}>
              Yes, change the year
            </Button>
          </div>
        </Modal>
      )}
    </div>
  );
}
