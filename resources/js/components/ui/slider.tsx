import * as SliderPrimitive from "@radix-ui/react-slider"
import * as React from "react"

import { cn } from "@/lib/utils"

type SliderProps = React.ComponentProps<typeof SliderPrimitive.Root> & {
  /** One name per handle, for screen readers. */
  thumbLabels: string[]
  /** Read a value aloud, such as 10 as "$10". */
  valueText?: (value: number) => string
}

function Slider({
  className,
  thumbLabels,
  valueText,
  value,
  ...props
}: SliderProps) {
  return (
    <SliderPrimitive.Root
      data-slot="slider"
      value={value}
      className={cn(
        "relative flex h-11 w-full touch-none items-center select-none",
        className
      )}
      {...props}
    >
      <SliderPrimitive.Track className="bg-border relative h-1.5 w-full grow overflow-hidden rounded-full">
        <SliderPrimitive.Range className="bg-primary absolute h-full" />
      </SliderPrimitive.Track>
      {thumbLabels.map((label, index) => (
        <SliderPrimitive.Thumb
          key={label}
          aria-label={label}
          aria-valuetext={value && valueText?.(value[index])}
          className="border-primary bg-background focus-visible:ring-ring/50 relative block size-7 cursor-grab rounded-full border-2 shadow-sm outline-none after:absolute after:-inset-2 focus-visible:ring-4 active:cursor-grabbing"
        />
      ))}
    </SliderPrimitive.Root>
  )
}

export { Slider }
