"use client";

import { useState } from "react";
import type { Registration } from "@/lib/types";
import { Field, Input, Select } from "./ui";

/** Grade level, then the section the student types. Submits `grade_level_id` and `section_name`. */
export function SectionPicker({
  options,
  initialGradeLevelId,
  initialSectionName,
  errors = {},
}: {
  options: Registration;
  initialGradeLevelId?: number;
  initialSectionName?: string;
  errors?: Record<string, string[]>;
}) {
  const [grade, setGrade] = useState<number | "">(initialGradeLevelId ?? "");
  const [section, setSection] = useState(initialSectionName ?? "");

  return (
    <>
      <Field label="Grade level" error={errors.grade_level_id}>
        <Select
          name="grade_level_id"
          value={grade}
          required
          onChange={(e) => {
            setGrade(Number(e.target.value) || "");
            setSection("");
          }}
        >
          <option value="">Choose…</option>
          {options.grade_levels.map((g) => (
            <option key={g.grade_level_id} value={g.grade_level_id}>
              {g.name}
            </option>
          ))}
        </Select>
      </Field>
      <Field label="Section" error={errors.section_name} hint="Type your section name">
        <Input
          name="section_name"
          list="section-names"
          value={section}
          maxLength={50}
          required
          disabled={!grade}
          autoComplete="off"
          onChange={(e) => setSection(e.target.value)}
        />
      </Field>
      {/* Suggests sections classmates already created. */}
      <datalist id="section-names">
        {options.sections
          .filter((s) => s.grade_level_id === grade)
          .map((s) => (
            <option key={s.section_id} value={s.section_name} />
          ))}
      </datalist>
    </>
  );
}
