"use client"

import * as React from "react"
import { cn } from "cn"
import { CheckIcon, ChevronDownIcon } from "lucide-react"

import {
  Command,
  CommandEmpty,
  CommandGroup,
  CommandInput,
  CommandItem,
  CommandList,
} from "@/Components/ui/command"
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from "@/Components/ui/popover"

export interface SearchableSelectOption {
  value: string
  label: React.ReactNode
  textValue: string
  disabled?: boolean
}

export interface SearchableSelectProps {
  id?: string
  value?: string
  defaultValue?: string
  onValueChange?: (value: string) => void
  options: SearchableSelectOption[]
  placeholder?: React.ReactNode
  searchPlaceholder?: string
  emptyText?: string
  disabled?: boolean
  size?: "sm" | "default"
  className?: string
  contentClassName?: string
  triggerPrefix?: React.ReactNode
  "aria-invalid"?: boolean | "true" | "false"
}

export function extractSelectNodeText(node: React.ReactNode): string {
  if (node === null || node === undefined || typeof node === "boolean") {
    return ""
  }
  if (typeof node === "string" || typeof node === "number") {
    return String(node)
  }
  if (Array.isArray(node)) {
    return node.map(extractSelectNodeText).join(" ").replace(/\s+/g, " ").trim()
  }
  if (React.isValidElement(node)) {
    return extractSelectNodeText(
      (node.props as { children?: React.ReactNode }).children
    )
  }
  return ""
}

export function SearchableSelect({
  id,
  value,
  defaultValue,
  onValueChange,
  options,
  placeholder = "Pilih...",
  searchPlaceholder = "Cari...",
  emptyText = "Data tidak ditemukan.",
  disabled = false,
  size = "default",
  className,
  contentClassName,
  triggerPrefix,
  "aria-invalid": ariaInvalid,
}: SearchableSelectProps) {
  const [open, setOpen] = React.useState(false)
  const [internalValue, setInternalValue] = React.useState(defaultValue ?? "")
  const isControlled = value !== undefined
  const currentValue = isControlled ? value : internalValue

  const selectedOption = React.useMemo(
    () => options.find((opt) => opt.value === currentValue),
    [options, currentValue]
  )

  const handleSelect = (selectedValue: string) => {
    if (!isControlled) {
      setInternalValue(selectedValue)
    }
    onValueChange?.(selectedValue)
    setOpen(false)
  }

  return (
    <Popover open={open} onOpenChange={setOpen} modal={true}>
      <PopoverTrigger asChild>
        <button
          id={id}
          type="button"
          role="combobox"
          aria-expanded={open}
          aria-invalid={ariaInvalid}
          disabled={disabled}
          data-slot="select-trigger"
          data-size={size}
          data-placeholder={!selectedOption ? "" : undefined}
          className={cn(
            "flex w-full items-center justify-between gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-left text-sm whitespace-nowrap shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 data-[placeholder]:text-muted-foreground data-[size=default]:h-9 data-[size=sm]:h-8 dark:bg-input/30 dark:hover:bg-input/50 dark:aria-invalid:ring-destructive/40 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4 [&_svg:not([class*='text-'])]:text-muted-foreground",
            className
          )}
        >
          <span className="flex min-w-0 flex-1 items-center gap-2 truncate">
            {triggerPrefix}
            <span className="truncate">
              {selectedOption ? selectedOption.label : placeholder}
            </span>
          </span>
          <ChevronDownIcon className="size-4 shrink-0 opacity-50" />
        </button>
      </PopoverTrigger>
      <PopoverContent
        align="start"
        sideOffset={4}
        className={cn(
          "z-[60] w-auto min-w-[max(15rem,var(--radix-popover-trigger-width))] max-w-[90vw] p-0",
          contentClassName
        )}
      >
        <Command
          filter={(itemValue, search, keywords) => {
            const term = search.trim().toLowerCase()
            if (!term) {
              return 1
            }
            const haystack = `${itemValue} ${(keywords ?? []).join(" ")}`.toLowerCase()
            const tokens = term.split(/\s+/).filter(Boolean)
            return tokens.every((token) => haystack.includes(token)) ? 1 : 0
          }}
        >
          <CommandInput placeholder={searchPlaceholder} className="h-9" />
          <CommandList
            className="max-h-60 overflow-y-auto overflow-x-hidden"
            onWheel={(e) => e.stopPropagation()}
            onTouchMove={(e) => e.stopPropagation()}
          >
            <CommandEmpty>{emptyText}</CommandEmpty>
            <CommandGroup>
              {options.map((opt, index) => {
                const isSelected = opt.value === currentValue
                return (
                  <CommandItem
                    key={`${opt.value}-${index}`}
                    value={`${index}__${opt.textValue || opt.value}__${opt.value}`}
                    keywords={[opt.textValue, opt.value]}
                    disabled={opt.disabled}
                    onSelect={() => {
                      if (!opt.disabled) {
                        handleSelect(opt.value)
                      }
                    }}
                    className="cursor-pointer"
                  >
                    <span className="flex-1 truncate">{opt.label}</span>
                    <CheckIcon
                      className={cn(
                        "ml-auto size-4 shrink-0",
                        isSelected ? "opacity-100" : "opacity-0"
                      )}
                    />
                  </CommandItem>
                )
              })}
            </CommandGroup>
          </CommandList>
        </Command>
      </PopoverContent>
    </Popover>
  )
}
