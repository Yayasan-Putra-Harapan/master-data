"use client"

import * as React from "react"
import { cn } from "cn"
import { CheckIcon, ChevronDownIcon, ChevronUpIcon } from "lucide-react"
import { Select as SelectPrimitive } from "radix-ui"

import {
  extractSelectNodeText,
  SearchableSelect,
  type SearchableSelectOption,
} from "@/Components/ui/searchable-select"

const DEFAULT_SEARCHABLE_THRESHOLD = 10

type ExtractedTriggerMeta = {
  id?: string
  className?: string
  disabled?: boolean
  size?: "sm" | "default"
  "aria-invalid"?: boolean | "true" | "false"
  placeholder?: React.ReactNode
  triggerPrefix?: React.ReactNode[]
}

function getComponentSlotName(type: unknown): string | undefined {
  if (!type || (typeof type !== "function" && typeof type !== "object")) {
    return undefined
  }
  const typed = type as { displayName?: string; name?: string }
  return typed.displayName ?? typed.name
}

function inspectTriggerChildren(
  node: React.ReactNode,
  meta: ExtractedTriggerMeta
): void {
  React.Children.forEach(node, (child) => {
    if (child === null || child === undefined || typeof child === "boolean") {
      return
    }
    if (!React.isValidElement(child)) {
      if (typeof child === "string" || typeof child === "number") {
        meta.triggerPrefix = [...(meta.triggerPrefix ?? []), child]
      }
      return
    }

    if (child.type === React.Fragment) {
      inspectTriggerChildren(
        (child.props as { children?: React.ReactNode }).children,
        meta
      )
      return
    }

    const slotName = getComponentSlotName(child.type)
    if (child.type === SelectValue || slotName === "SelectValue") {
      const valueProps = child.props as { placeholder?: React.ReactNode }
      if (valueProps.placeholder !== undefined) {
        meta.placeholder = valueProps.placeholder
      }
      return
    }

    meta.triggerPrefix = [...(meta.triggerPrefix ?? []), child]
  })
}

function collectSelectItems(
  node: React.ReactNode,
  options: SearchableSelectOption[]
): void {
  React.Children.forEach(node, (child) => {
    if (child === null || child === undefined || typeof child === "boolean") {
      return
    }
    if (!React.isValidElement(child)) {
      return
    }

    const slotName = getComponentSlotName(child.type)
    if (child.type === SelectItem || slotName === "SelectItem") {
      const itemProps = child.props as {
        value?: string
        disabled?: boolean
        children?: React.ReactNode
      }
      if (itemProps.value !== undefined) {
        options.push({
          value: String(itemProps.value),
          label: itemProps.children ?? itemProps.value,
          textValue: extractSelectNodeText(itemProps.children),
          disabled: itemProps.disabled,
        })
      }
      return
    }

    const props = child.props as { children?: React.ReactNode }
    if (props.children !== undefined) {
      collectSelectItems(props.children, options)
    }
  })
}

function parseSelectChildren(children: React.ReactNode): {
  trigger: ExtractedTriggerMeta
  contentClassName?: string
  options: SearchableSelectOption[]
} {
  const trigger: ExtractedTriggerMeta = {}
  let contentClassName: string | undefined
  const options: SearchableSelectOption[] = []

  const visit = (node: React.ReactNode) => {
    React.Children.forEach(node, (child) => {
      if (!React.isValidElement(child)) {
        return
      }
      if (child.type === React.Fragment) {
        visit((child.props as { children?: React.ReactNode }).children)
        return
      }

      const slotName = getComponentSlotName(child.type)
      if (child.type === SelectTrigger || slotName === "SelectTrigger") {
        const props = child.props as {
          id?: string
          className?: string
          disabled?: boolean
          size?: "sm" | "default"
          "aria-invalid"?: boolean | "true" | "false"
          children?: React.ReactNode
        }
        trigger.id = props.id
        trigger.className = props.className
        trigger.disabled = props.disabled
        trigger.size = props.size
        trigger["aria-invalid"] = props["aria-invalid"]
        inspectTriggerChildren(props.children, trigger)
        return
      }

      if (child.type === SelectContent || slotName === "SelectContent") {
        const props = child.props as {
          className?: string
          children?: React.ReactNode
        }
        contentClassName = props.className
        collectSelectItems(props.children, options)
      }
    })
  }

  visit(children)
  return { trigger, contentClassName, options }
}

type SelectProps = React.ComponentProps<typeof SelectPrimitive.Root> & {
  searchable?: boolean
  searchableThreshold?: number
  searchPlaceholder?: string
  emptyText?: string
}

function Select({
  searchable,
  searchableThreshold = DEFAULT_SEARCHABLE_THRESHOLD,
  searchPlaceholder,
  emptyText,
  children,
  ...props
}: SelectProps) {
  const parsed = React.useMemo(() => parseSelectChildren(children), [children])
  const useSearchable =
    searchable !== undefined
      ? searchable
      : parsed.options.length > searchableThreshold

  if (useSearchable) {
    return (
      <SearchableSelect
        id={parsed.trigger.id}
        value={props.value}
        defaultValue={props.defaultValue}
        onValueChange={props.onValueChange}
        options={parsed.options}
        placeholder={parsed.trigger.placeholder}
        searchPlaceholder={searchPlaceholder}
        emptyText={emptyText}
        disabled={Boolean(props.disabled || parsed.trigger.disabled)}
        size={parsed.trigger.size ?? "default"}
        className={parsed.trigger.className}
        contentClassName={parsed.contentClassName}
        triggerPrefix={
          parsed.trigger.triggerPrefix && parsed.trigger.triggerPrefix.length > 0
            ? parsed.trigger.triggerPrefix
            : undefined
        }
        aria-invalid={parsed.trigger["aria-invalid"]}
      />
    )
  }

  return (
    <SelectPrimitive.Root data-slot="select" {...props}>
      {children}
    </SelectPrimitive.Root>
  )
}

function SelectGroup({
  ...props
}: React.ComponentProps<typeof SelectPrimitive.Group>) {
  return <SelectPrimitive.Group data-slot="select-group" {...props} />
}

function SelectValue({
  ...props
}: React.ComponentProps<typeof SelectPrimitive.Value>) {
  return <SelectPrimitive.Value data-slot="select-value" {...props} />
}

function SelectTrigger({
  className,
  size = "default",
  children,
  ...props
}: React.ComponentProps<typeof SelectPrimitive.Trigger> & {
  size?: "sm" | "default"
}) {
  return (
    <SelectPrimitive.Trigger
      data-slot="select-trigger"
      data-size={size}
      className={cn(
        "flex w-full min-w-0 max-w-full overflow-hidden items-center justify-between gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-sm whitespace-nowrap shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 data-[placeholder]:text-muted-foreground data-[size=default]:h-9 data-[size=sm]:h-8 *:data-[slot=select-value]:block *:data-[slot=select-value]:min-w-0 *:data-[slot=select-value]:flex-1 *:data-[slot=select-value]:truncate *:data-[slot=select-value]:text-left dark:bg-input/30 dark:hover:bg-input/50 dark:aria-invalid:ring-destructive/40 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4 [&_svg:not([class*='text-'])]:text-muted-foreground",
        className
      )}
      {...props}
    >
      {children}
      <SelectPrimitive.Icon asChild>
        <ChevronDownIcon className="size-4 opacity-50" />
      </SelectPrimitive.Icon>
    </SelectPrimitive.Trigger>
  )
}

function SelectContent({
  className,
  children,
  position = "item-aligned",
  align = "center",
  ...props
}: React.ComponentProps<typeof SelectPrimitive.Content>) {
  return (
    <SelectPrimitive.Portal>
      <SelectPrimitive.Content
        data-slot="select-content"
        className={cn(
          "relative z-50 max-h-(--radix-select-content-available-height) min-w-[8rem] max-w-[calc(100vw-2rem)] origin-(--radix-select-content-transform-origin) overflow-x-hidden overflow-y-auto rounded-md border bg-popover text-popover-foreground shadow-md data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95 data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95",
          position === "popper" &&
            "data-[side=bottom]:translate-y-1 data-[side=left]:-translate-x-1 data-[side=right]:translate-x-1 data-[side=top]:-translate-y-1",
          className
        )}
        position={position}
        align={align}
        {...props}
      >
        <SelectScrollUpButton />
        <SelectPrimitive.Viewport
          className={cn(
            "p-1",
            position === "popper" &&
              "h-[var(--radix-select-trigger-height)] w-full min-w-[var(--radix-select-trigger-width)] scroll-my-1"
          )}
        >
          {children}
        </SelectPrimitive.Viewport>
        <SelectScrollDownButton />
      </SelectPrimitive.Content>
    </SelectPrimitive.Portal>
  )
}

function SelectLabel({
  className,
  ...props
}: React.ComponentProps<typeof SelectPrimitive.Label>) {
  return (
    <SelectPrimitive.Label
      data-slot="select-label"
      className={cn("px-2 py-1.5 text-xs text-muted-foreground", className)}
      {...props}
    />
  )
}

function SelectItem({
  className,
  children,
  ...props
}: React.ComponentProps<typeof SelectPrimitive.Item>) {
  return (
    <SelectPrimitive.Item
      data-slot="select-item"
      className={cn(
        "relative flex w-full cursor-default items-center gap-2 rounded-sm py-1.5 pr-8 pl-2 text-sm outline-hidden select-none focus:bg-accent focus:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4 [&_svg:not([class*='text-'])]:text-muted-foreground *:[span]:last:flex *:[span]:last:items-center *:[span]:last:gap-2",
        className
      )}
      {...props}
    >
      <span
        data-slot="select-item-indicator"
        className="absolute right-2 flex size-3.5 items-center justify-center"
      >
        <SelectPrimitive.ItemIndicator>
          <CheckIcon className="size-4" />
        </SelectPrimitive.ItemIndicator>
      </span>
      <SelectPrimitive.ItemText>{children}</SelectPrimitive.ItemText>
    </SelectPrimitive.Item>
  )
}

function SelectSeparator({
  className,
  ...props
}: React.ComponentProps<typeof SelectPrimitive.Separator>) {
  return (
    <SelectPrimitive.Separator
      data-slot="select-separator"
      className={cn("pointer-events-none -mx-1 my-1 h-px bg-border", className)}
      {...props}
    />
  )
}

function SelectScrollUpButton({
  className,
  ...props
}: React.ComponentProps<typeof SelectPrimitive.ScrollUpButton>) {
  return (
    <SelectPrimitive.ScrollUpButton
      data-slot="select-scroll-up-button"
      className={cn(
        "flex cursor-default items-center justify-center py-1",
        className
      )}
      {...props}
    >
      <ChevronUpIcon className="size-4" />
    </SelectPrimitive.ScrollUpButton>
  )
}

function SelectScrollDownButton({
  className,
  ...props
}: React.ComponentProps<typeof SelectPrimitive.ScrollDownButton>) {
  return (
    <SelectPrimitive.ScrollDownButton
      data-slot="select-scroll-down-button"
      className={cn(
        "flex cursor-default items-center justify-center py-1",
        className
      )}
      {...props}
    >
      <ChevronDownIcon className="size-4" />
    </SelectPrimitive.ScrollDownButton>
  )
}

Select.displayName = "Select"
SelectTrigger.displayName = "SelectTrigger"
SelectValue.displayName = "SelectValue"
SelectContent.displayName = "SelectContent"
SelectItem.displayName = "SelectItem"

export {
  SearchableSelect,
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectScrollDownButton,
  SelectScrollUpButton,
  SelectSeparator,
  SelectTrigger,
  SelectValue,
}
